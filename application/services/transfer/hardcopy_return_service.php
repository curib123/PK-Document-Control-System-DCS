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
        $scope = $this->ci->Document_model->scope('hardcopy', $viewer, 'visible_doc');
        return $this->ci->db->query(
            "SELECT b.id,b.borrower_name,b.borrowed_on,b.due_on,
                GROUP_CONCAT(CONCAT_WS(' · ',d.title,d.sequence_number,l.name) ORDER BY d.title SEPARATOR '; ') AS documents
             FROM hardcopy_borrows b
             JOIN hardcopy_borrow_documents bd ON bd.borrow_id=b.id
             JOIN hardcopy_documents d ON d.id=bd.hardcopy_id
             LEFT JOIN locations l ON l.id=bd.borrowed_location_id
             WHERE b.status='borrowed'
               AND NOT EXISTS (
                 SELECT 1 FROM hardcopy_borrow_documents hidden_bd
                 JOIN hardcopy_documents visible_doc ON visible_doc.id=hidden_bd.hardcopy_id
                 WHERE hidden_bd.borrow_id=b.id AND NOT ($scope)
               )
             GROUP BY b.id,b.borrower_name,b.borrowed_on,b.due_on
             ORDER BY b.borrowed_on,b.id",
            []
        )->result_array();
    }

    public function assert_returnable(int $borrowId, array $viewer): array
    {
        $borrow = $this->ci->db->get_where('hardcopy_borrows', [
            'id' => $borrowId, 'status' => 'borrowed'
        ])->row_array();
        if (!$borrow)
            throw new DomainException('This hardcopy borrow has already been returned or is unavailable.');
        $items = $this->ci->db->get_where('hardcopy_borrow_documents', ['borrow_id' => $borrowId])->result_array();
        if (!$items)
            throw new DomainException('This borrow record has no hardcopy documents to return.');
        foreach ($items as $item)
            if (!$this->ci->Document_model->visible('hardcopy', (int) $item['hardcopy_id'], $viewer))
                throw new DomainException('One or more hardcopies in this borrow are outside your authorized scope.');
        return $borrow;
    }

    /** Prevent two return confirmation workflows from being open for one borrow. */
    public function reserve_request(int $requestId, int $borrowId): array
    {
        $borrow = $this->ci->db->query(
            'SELECT * FROM hardcopy_borrows WHERE id=? FOR UPDATE', [$borrowId]
        )->row_array();
        if (!$borrow || $borrow['status'] !== 'borrowed')
            throw new DomainException('This hardcopy borrow has already been returned.');
        $duplicate = $this->ci->db->query(
            "SELECT id FROM requests
             WHERE type='hardcopy_return' AND status IN ('submitted','returned') AND id != ?
               AND CAST(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.borrow_id')) AS UNSIGNED)=?
             LIMIT 1",
            [$requestId, $borrowId]
        )->row_array();
        if ($duplicate)
            throw new DomainException('A return confirmation request is already open for this borrow.');
        return $borrow;
    }

    /** Complete the approved confirmation and restore every hardcopy to its saved place. */
    public function complete(int $requestId, int $borrowId, string $returnerName, int $actorId): array
    {
        $borrow = $this->ci->db->query(
            'SELECT * FROM hardcopy_borrows WHERE id=? FOR UPDATE', [$borrowId]
        )->row_array();
        $returnerName = trim($returnerName);
        if ($returnerName === '' || mb_strlen($returnerName) > 190)
            throw new DomainException('Enter the name of the person who returned the hardcopy.');
        if (!$borrow || $borrow['status'] !== 'borrowed')
            throw new DomainException('This borrow was already returned or is no longer available.');
        $items = $this->ci->db->query(
            'SELECT bd.*,d.status AS document_status FROM hardcopy_borrow_documents bd
             JOIN hardcopy_documents d ON d.id=bd.hardcopy_id
             WHERE bd.borrow_id=? ORDER BY bd.id FOR UPDATE', [$borrowId]
        )->result_array();
        if (!$items)
            throw new DomainException('No hardcopy documents are linked to this borrow.');
        foreach ($items as $item) {
            if ($item['document_status'] !== 'active' || empty($item['borrowed_location_id']))
                throw new DomainException('A hardcopy or its recorded return location is unavailable.');
            $this->ci->db->set('version', 'version+1', FALSE)->where('id', (int) $item['hardcopy_id'])
                ->update('hardcopy_documents', [
                'area_id' => $item['borrowed_area_id'],
                'specific_id' => $item['borrowed_specific_id'],
                'asset_id' => $item['borrowed_asset_id'],
                'location_id' => $item['borrowed_location_id']
            ]);
            $this->ci->db->where('id', (int) $item['id'])->update('hardcopy_borrow_documents', [
                'returned_at' => date('Y-m-d H:i:s'),
                'returned_location_id' => (int) $item['borrowed_location_id']
            ]);
        }
        $returnedAt = date('Y-m-d H:i:s');
        $this->ci->db->where('id', $borrowId)->where('status', 'borrowed')->update('hardcopy_borrows', [
            'status' => 'returned',
            'returned_at' => $returnedAt,
            'returned_by' => $actorId,
            'returned_by_name' => $returnerName
        ]);
        return [
            'borrow_id' => $borrowId,
            'return_request_id' => $requestId,
            'returned_at' => $returnedAt,
            'returned_by' => $actorId,
            'returned_by_name' => $returnerName,
            'hardcopy_count' => count($items),
            'returned_location_ids' => array_values(array_unique(array_map('intval', array_column($items, 'borrowed_location_id'))))
        ];
    }
}
