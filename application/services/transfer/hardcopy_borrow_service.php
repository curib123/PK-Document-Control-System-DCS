<?php
defined('BASEPATH') OR exit('No direct script access allowed');

final class Hardcopy_borrow_service
{
    private $ci;

    public function __construct()
    {
        $this->ci =& get_instance();
    }

    /** Record the approved external loan and its complete hardcopy set atomically. */
    public function approve(int $requestId, array $payload, int $actorId): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) ($payload['hardcopy_ids'] ?? [])))));
        if (!$requestId || !$ids || trim((string) ($payload['borrower_name'] ?? '')) === '')
            throw new DomainException('The approved borrow request is missing its borrower or hardcopy documents.');

        $documents = [];
        foreach ($ids as $id) {
            $document = $this->ci->db->query(
                'SELECT * FROM hardcopy_documents WHERE id=? FOR UPDATE', [$id]
            )->row_array();
            if (!$document || $document['status'] !== 'active')
                throw new DomainException('A selected hardcopy is no longer active. Return the request for correction.');
            $openLoan = $this->ci->db->query(
                'SELECT bd.id FROM hardcopy_borrow_documents bd JOIN hardcopy_borrows b ON b.id=bd.borrow_id
                 WHERE bd.hardcopy_id=? AND bd.returned_at IS NULL AND b.status=\'borrowed\' LIMIT 1', [$id]
            )->row_array();
            if ($openLoan)
                throw new DomainException('A selected hardcopy is already borrowed. Return the request for correction.');
            if ($this->ci->db->get_where('transfers', [
                'hardcopy_id' => $id, 'status' => 'for_transfer'
            ])->row_array() || $this->ci->db->get_where('transfers', [
                'hardcopy_id' => $id, 'status' => 'in_transit'
            ])->row_array())
                throw new DomainException('A selected hardcopy is in an internal transfer and cannot be borrowed yet.');
            $documents[$id] = $document;
        }

        $this->ci->db->insert('hardcopy_borrows', [
            'request_id' => $requestId,
            'borrower_name' => trim((string) $payload['borrower_name']),
            'subsidiary_name' => trim((string) ($payload['borrow_subsidiary'] ?? '')) ?: NULL,
            'borrowed_on' => $payload['borrowed_on'],
            'due_on' => ($payload['due_on'] ?? '') ?: NULL,
            'duration_days' => (int) ($payload['duration_days'] ?? 0) ?: NULL,
            'approved_by' => $actorId,
            'status' => 'borrowed'
        ]);
        $borrowId = (int) $this->ci->db->insert_id();
        foreach ($ids as $id)
            $this->ci->db->insert('hardcopy_borrow_documents', [
                'borrow_id' => $borrowId,
                'hardcopy_id' => $id,
                'borrowed_area_id' => $documents[$id]['area_id'],
                'borrowed_specific_id' => $documents[$id]['specific_id'],
                'borrowed_asset_id' => $documents[$id]['asset_id'],
                'borrowed_location_id' => $documents[$id]['location_id']
            ]);
        return ['borrow_id' => $borrowId, 'hardcopy_count' => count($ids)];
    }
}
