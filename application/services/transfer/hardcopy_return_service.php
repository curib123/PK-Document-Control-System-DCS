<?php
defined('BASEPATH') OR exit('No direct script access allowed');

final class Hardcopy_return_service
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
        $this->ci->load->model('Document_model');
    }

    public function options(array $viewer): array
    {
        $scope = $this->ci->Document_model->scope('hardcopy', $viewer, 'd');
        return $this->ci->db->query(
            "SELECT bd.id AS borrow_document_id,b.id AS borrow_id,b.borrower_name,b.borrowed_on,b.due_on,
                d.title,d.sequence_number,l.name AS return_location
             FROM hardcopy_borrows b
             JOIN hardcopy_borrow_documents bd ON bd.borrow_id=b.id
             JOIN hardcopy_documents d ON d.id=bd.hardcopy_id
             LEFT JOIN locations l ON l.id=bd.borrowed_location_id
             WHERE b.status='borrowed'
               AND bd.returned_at IS NULL AND ($scope)
             ORDER BY b.borrowed_on,b.id,d.title",
            []
        )->result_array();
    }

    public function document_ids(array $ids, int $legacyBorrowId = 0): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));
        if (!$ids && $legacyBorrowId > 0)
            $ids = array_map('intval', array_column($this->ci->db->select('bd.id')->from('hardcopy_borrow_documents bd')
                ->join('hardcopy_borrows b', 'b.id=bd.borrow_id')->where('bd.borrow_id', $legacyBorrowId)
                ->where('b.status', 'borrowed')->where('bd.returned_at IS NULL', NULL, FALSE)->get()->result_array(), 'id'));
        return $ids;
    }

    private function lock_borrows_for_items(array $ids): void
    {
        if (!$ids) return;
        $borrowIds = array_values(array_unique(array_map('intval', array_column(
            $this->ci->db->where_in('id', $ids)->get('hardcopy_borrow_documents')->result_array(),
            'borrow_id'
        ))));
        sort($borrowIds, SORT_NUMERIC);
        if ($borrowIds)
            $this->ci->db->query(
                'SELECT id FROM hardcopy_borrows WHERE id IN (' . implode(',', array_fill(0, count($borrowIds), '?')) .
                ') ORDER BY id FOR UPDATE',
                $borrowIds
            )->result_array();
    }

    public function assert_returnable(array $ids, array $viewer, int $legacyBorrowId = 0): array
    {
        $ids = $this->document_ids($ids, $legacyBorrowId);
        if (!$ids)
            throw new DomainException('Select one or more borrowed hardcopy documents to return.');
        $items = $this->ci->db->select('bd.id,bd.hardcopy_id,b.id AS borrow_id')
            ->from('hardcopy_borrow_documents bd')->join('hardcopy_borrows b', 'b.id=bd.borrow_id')
            ->where_in('bd.id', $ids)->where('b.status', 'borrowed')->where('bd.returned_at IS NULL', NULL, FALSE)
            ->get()->result_array();
        if (count($items) !== count($ids))
            throw new DomainException('One or more selected hardcopies have already been returned or are unavailable.');
        foreach ($items as $item)
            if (!$this->ci->Document_model->visible('hardcopy', (int) $item['hardcopy_id'], $viewer))
                throw new DomainException('One or more hardcopies in this borrow are outside your authorized scope.');
        return $items;
    }

    /** Prevent overlapping return confirmation workflows for the same documents. */
    public function reserve_request(int $requestId, array $ids, int $legacyBorrowId = 0): array
    {
        $ids = $this->document_ids($ids, $legacyBorrowId);
        if (!$ids)
            throw new DomainException('Select one or more borrowed hardcopy documents to return.');
        $this->lock_borrows_for_items($ids);
        $items = $this->ci->db->query(
            'SELECT bd.id,bd.borrow_id FROM hardcopy_borrow_documents bd
             JOIN hardcopy_borrows b ON b.id=bd.borrow_id
             WHERE bd.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ')
               AND b.status=\'borrowed\' AND bd.returned_at IS NULL ORDER BY bd.id FOR UPDATE',
            $ids
        )->result_array();
        if (count($items) !== count($ids))
            throw new DomainException('One or more selected hardcopies have already been returned.');
        $openRequests = $this->ci->db->select('id,payload')->from('requests')->where('type', 'hardcopy_return')
            ->where_in('status', ['submitted', 'returned'])->where('id !=', $requestId)->get()->result_array();
        foreach ($openRequests as $open) {
            $payload = json_decode((string) $open['payload'], TRUE) ?: [];
            $openIds = $this->document_ids((array) ($payload['borrow_document_ids'] ?? []), (int) ($payload['borrow_id'] ?? 0));
            if (array_intersect($ids, $openIds))
                throw new DomainException('A return confirmation request is already open for one or more selected hardcopies.');
        }
        return $items;
    }

    /** Complete only the selected documents and restore each to its saved place. */
    public function complete(int $requestId, array $ids, string $returnerName, int $actorId, int $legacyBorrowId = 0): array
    {
        $returnerName = trim($returnerName);
        if ($returnerName === '' || mb_strlen($returnerName) > 190)
            throw new DomainException('Enter the name of the person who returned the hardcopy.');
        $ids = $this->document_ids($ids, $legacyBorrowId);
        if (!$ids)
            throw new DomainException('Select one or more borrowed hardcopy documents to return.');
        $this->lock_borrows_for_items($ids);
        $items = $this->ci->db->query(
            'SELECT bd.*,b.status AS borrow_status,d.status AS document_status FROM hardcopy_borrow_documents bd
             JOIN hardcopy_borrows b ON b.id=bd.borrow_id
             JOIN hardcopy_documents d ON d.id=bd.hardcopy_id
             WHERE bd.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY bd.id FOR UPDATE', $ids
        )->result_array();
        if (count($items) !== count($ids))
            throw new DomainException('One or more selected hardcopies are no longer available.');
        $returnedAt = date('Y-m-d H:i:s');
        $borrowIds = [];
        foreach ($items as $item) {
            if ($item['borrow_status'] !== 'borrowed' || !empty($item['returned_at']) ||
                $item['document_status'] !== 'active' || empty($item['borrowed_location_id']))
                throw new DomainException('A hardcopy or its recorded return location is unavailable.');
            $this->ci->db->set('version', 'version+1', FALSE)->where('id', (int) $item['hardcopy_id'])
                ->update('hardcopy_documents', [
                'area_id' => $item['borrowed_area_id'],
                'specific_id' => $item['borrowed_specific_id'],
                'asset_id' => $item['borrowed_asset_id'],
                'location_id' => $item['borrowed_location_id']
            ]);
            $this->ci->db->where('id', (int) $item['id'])->update('hardcopy_borrow_documents', [
                'returned_at' => $returnedAt,
                'returned_location_id' => (int) $item['borrowed_location_id'],
                'returned_by_name' => $returnerName,
                'return_confirmed_by' => $actorId
            ]);
            $borrowIds[(int) $item['borrow_id']] = (int) $item['borrow_id'];
        }
        $completedBorrows = [];
        foreach ($borrowIds as $borrowId) {
            $openItems = $this->ci->db->where('borrow_id', $borrowId)->where('returned_at IS NULL', NULL, FALSE)
                ->count_all_results('hardcopy_borrow_documents');
            if ($openItems === 0) {
                $this->ci->db->where('id', $borrowId)->where('status', 'borrowed')->update('hardcopy_borrows', [
                    'status' => 'returned',
                    'returned_at' => $returnedAt,
                    'returned_by' => $actorId,
                    'returned_by_name' => $returnerName
                ]);
                $completedBorrows[] = $borrowId;
            }
        }
        return [
            'return_request_id' => $requestId,
            'returned_at' => $returnedAt,
            'returned_by' => $actorId,
            'returned_by_name' => $returnerName,
            'hardcopy_count' => count($items),
            'returned_location_ids' => array_values(array_unique(array_map('intval', array_column($items, 'borrowed_location_id')))),
            'completed_borrow_ids' => $completedBorrows
        ];
    }
}
