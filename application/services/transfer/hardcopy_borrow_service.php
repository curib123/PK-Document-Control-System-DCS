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

        foreach ($ids as $id) {
            $document = $this->ci->db->query(
                'SELECT id,status FROM hardcopy_documents WHERE id=? FOR UPDATE', [$id]
            )->row_array();
            if (!$document || $document['status'] !== 'active')
                throw new DomainException('A selected hardcopy is no longer active. Return the request for correction.');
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
                'hardcopy_id' => $id
            ]);
        return ['borrow_id' => $borrowId, 'hardcopy_count' => count($ids)];
    }
}
