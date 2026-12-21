<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/** Bounded, page-batched related records; never load another document's history. */
class Document_detail_model extends CI_Model
{
    public function for_page($domain, array $rows, array $viewer, array $fileHistories): array
    {
        if (!$rows)
            return [];
        $this->load->model('Document_model');
        $this->load->model('Permission_model');
        if ($domain === 'hardcopy')
            require_once APPPATH . 'services/documents/retention_countdown.php';
        $permissions = $this->Permission_model->for_user($viewer);
        $can = static function ($module, $action) use ($permissions) {
            return isset($permissions['*']) || !empty($permissions[$module][$action]);
        };
        $ids = array_values(array_unique(array_map('intval', array_column($rows, 'id'))));
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $table = $this->Document_model->config($domain)['table'];
        $scope = $this->Document_model->scope($domain, $viewer);
        $userId = (int) $viewer['id'];
        $roleId = (int) $viewer['role_id'];
        $requestColumn = $domain === 'softcopy' ? 'softcopy_id' : 'hardcopy_id';
        $documentRequestLink = "r.$requestColumn=d.id";
        if ($domain === 'hardcopy') {
            $documentRequestLink = "(
                r.hardcopy_id=d.id
                OR (r.type='hardcopy_borrow' AND JSON_CONTAINS(r.payload, CAST(d.id AS CHAR), '$.hardcopy_ids'))
                OR (r.type='hardcopy_return' AND EXISTS (
                    SELECT 1 FROM hardcopy_borrow_documents history_bd
                    JOIN hardcopy_borrows history_b ON history_b.id=history_bd.borrow_id
                    WHERE history_bd.hardcopy_id=d.id
                      AND (JSON_CONTAINS(r.payload, CAST(history_bd.id AS CHAR), '$.borrow_document_ids')
                           OR JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.borrow_id'))=CAST(history_b.id AS CHAR))
                ))
            )";
        }
        $requestJoin = $domain === 'hardcopy' ? $documentRequestLink : "d.id=r.$requestColumn";
        $requestScope = $can('requests', 'view_all') ? '1=1' :
            '(r.requested_by=' . $userId . ' OR EXISTS (SELECT 1 FROM workflow_steps own_step WHERE own_step.request_id=r.id AND ' .
            '(own_step.assigned_user_id=' . $userId . " OR (JSON_UNQUOTE(JSON_EXTRACT(own_step.assignment,'$.type'))='role' AND " .
            "CAST(JSON_UNQUOTE(JSON_EXTRACT(own_step.assignment,'$.value')) AS UNSIGNED)=$roleId))))";
        $requests = $this->db->query("SELECT recent.* FROM (
            SELECT r.id,d.id AS document_id,r.reference,r.type,r.status,r.created_at,
                JSON_UNQUOTE(JSON_EXTRACT(r.payload,'$.subject')) AS subject,
                ROW_NUMBER() OVER (PARTITION BY d.id ORDER BY r.created_at DESC,r.id DESC) AS row_rank
            FROM requests r JOIN $table d ON $requestJoin
            WHERE d.id IN ($placeholders) AND ($scope) AND ($requestScope)
              AND $documentRequestLink
            ) recent WHERE recent.row_rank<=25 ORDER BY recent.created_at DESC, recent.id DESC", $ids)->result_array();
        $requestIds = array_column($requests, 'id');
        $histories = [];
        if ($requestIds) {
            $slots = implode(',', array_fill(0, count($requestIds), '?'));
            $historyRows = $this->db->query("SELECT recent.* FROM (
                SELECT h.request_id,h.step_id,s.label AS step_label,h.action,h.user_name,h.position_title,h.comments,h.created_at,
                    ROW_NUMBER() OVER (PARTITION BY h.request_id ORDER BY h.id DESC) AS row_rank
                FROM workflow_history h LEFT JOIN workflow_steps s ON s.id=h.step_id AND s.request_id=h.request_id
                WHERE h.request_id IN ($slots)
                ) recent WHERE recent.row_rank<=30 ORDER BY recent.created_at DESC", $requestIds)->result_array();
            foreach ($historyRows as $history)
                $histories[$history['request_id']][] = $history;
        }
        $requestsByDoc = [];
        $approvalsByDoc = [];
        foreach ($requests as $request) {
            $requestsByDoc[$request['document_id']][$request['reference']] =
                ucwords(str_replace('_', ' ', $request['type'])) . ' · ' . ucfirst($request['status']) . ' · ' . ($request['subject'] ?? '');
            foreach ($histories[$request['id']] ?? [] as $event) {
                $event['request_reference'] = $request['reference'];
                $approvalsByDoc[$request['document_id']][] = $event;
            }
        }
        $transfersByDoc = [];
        $borrowsByDoc = [];
        $latestBorrowByDoc = [];
        $returnsByDoc = [];
        if ($domain === 'hardcopy' && $can('transfer', 'view') && $this->db->table_exists('hardcopy_borrows')) {
            $borrows = $this->db->query(
                "SELECT bd.hardcopy_id,b.id AS borrow_id,b.borrower_name,bd.returned_by_name,b.borrowed_on,b.due_on,
                    CASE WHEN bd.returned_at IS NULL THEN 'borrowed' ELSE 'returned' END AS status,
                    bd.returned_at,returned_location.name AS returned_location
                 FROM hardcopy_borrow_documents bd
                 JOIN hardcopy_borrows b ON b.id=bd.borrow_id
                 LEFT JOIN locations returned_location ON returned_location.id=bd.returned_location_id
                 WHERE bd.hardcopy_id IN ($placeholders)
                 ORDER BY b.id DESC",
                $ids
            )->result_array();
            foreach ($borrows as $borrow) {
                $details = 'Borrowed on ' . $borrow['borrowed_on'];
                if (!empty($borrow['due_on'])) $details .= ' · expected return ' . $borrow['due_on'];
                if ($borrow['status'] === 'returned')
                    $details .= ' · returned ' . $borrow['returned_at'] .
                        (!empty($borrow['returned_by_name']) ? ' by ' . $borrow['returned_by_name'] : '') .
                        (!empty($borrow['returned_location']) ? ' to ' . $borrow['returned_location'] : '');
                $borrowsByDoc[(int) $borrow['hardcopy_id']][] = [
                    'step_label' => $borrow['borrower_name'],
                    'borrow_reference' => 'Borrow #' . $borrow['borrow_id'],
                    'status' => $borrow['status'],
                    'created_at' => $borrow['borrowed_on'],
                    'comments' => $details
                ];
            }
        }
        if ($domain === 'hardcopy' && $this->db->table_exists('hardcopy_borrows')) {
            $returns = $this->db->query(
                "SELECT bd.hardcopy_id,b.borrower_name,bd.returned_by_name,bd.returned_at,
                    returned_location.name AS returned_location,
                    CONCAT_WS(' ',confirmer.first_name,confirmer.last_name) AS return_confirmed_by
                 FROM hardcopy_borrow_documents bd
                 JOIN hardcopy_borrows b ON b.id=bd.borrow_id
                 LEFT JOIN locations returned_location ON returned_location.id=bd.returned_location_id
                 LEFT JOIN users confirmer ON confirmer.id=bd.return_confirmed_by
                 WHERE bd.hardcopy_id IN ($placeholders)
                 ORDER BY bd.id DESC",
                $ids
            )->result_array();
            foreach ($returns as $return) {
                $id = (int) $return['hardcopy_id'];
                if (!isset($latestBorrowByDoc[$id]))
                    $latestBorrowByDoc[$id] = [
                        'borrower_name' => $return['borrower_name'] ?? '',
                        'borrowed_on' => $return['borrowed_on'] ?? '',
                        'due_on' => $return['due_on'] ?? ''
                    ];
                if ($return['returned_at'] === NULL)
                    continue;
                if (!isset($returnsByDoc[$id]))
                    $returnsByDoc[$id] = [
                        'Borrower' => $return['borrower_name'] ?? '',
                        'Returned By' => $return['returned_by_name'] ?? '',
                        'Returned On' => $return['returned_at'] ?? '',
                        'Returned Location' => $return['returned_location'] ?? '',
                        'Confirmed By' => $return['return_confirmed_by'] ?? ''
                    ];
            }
        }
        if ($domain === 'hardcopy' && $can('transfer', 'view')) {
            $transferScope = $can('transfer', 'view_all') ? '1=1' : "(t.current_holder_id=$userId OR t.recipient_id=$userId)";
            $transfers = $this->db->query("SELECT recent.* FROM (
                SELECT t.id,t.hardcopy_id,t.status,t.created_at,t.transferred_at,t.accepted_at,t.reason,t.comments,
                    CONCAT_WS(' ',holder.first_name,holder.last_name) AS holder,
                    CONCAT_WS(' ',recipient.first_name,recipient.last_name) AS recipient,
                    ROW_NUMBER() OVER (PARTITION BY t.hardcopy_id ORDER BY t.id DESC) AS row_rank
                FROM transfers t JOIN hardcopy_documents d ON d.id=t.hardcopy_id
                JOIN users holder ON holder.id=t.current_holder_id JOIN users recipient ON recipient.id=t.recipient_id
                WHERE d.id IN ($placeholders) AND ($scope) AND ($transferScope)
                ) recent WHERE recent.row_rank<=25 ORDER BY recent.created_at DESC", $ids)->result_array();
            foreach ($transfers as $transfer) {
                $base = [
                    'step_label' => $transfer['holder'] . ' → ' . $transfer['recipient'],
                    'transfer_reference' => 'Transfer #' . $transfer['id']
                ];
                $remarks = [];
                if (!empty($transfer['reason']))
                    $remarks[] = 'Reason: ' . $transfer['reason'];
                if (!empty($transfer['comments']))
                    $remarks[] = 'Comments: ' . $transfer['comments'];
                foreach ([
                    ['for_transfer', $transfer['created_at'], $transfer['holder'], 'Current holder'],
                    ['in_transit', $transfer['transferred_at'], $transfer['holder'], 'Sender'],
                    ['accepted', $transfer['accepted_at'], $transfer['recipient'], 'Recipient']
                ] as [$action, $timestamp, $actor, $role]) {
                    // Saved status can be known even when a legacy timestamp is absent.
                    if ($action !== 'for_transfer' && !$timestamp && $transfer['status'] !== $action)
                        continue;
                    $transfersByDoc[$transfer['hardcopy_id']][] = $base + [
                        'action' => $action,
                        'created_at' => $timestamp,
                        'user_name' => $actor,
                        'position_title' => $role,
                        'comments' => $action === 'for_transfer' ? implode("\n", $remarks) : ''
                    ];
                }
            }
        }
        $disposalsByDoc = [];
        $disposedIds = array_map('intval', array_column(array_filter(
            $rows,
            static function ($row) {
                return $row['status'] === 'disposed';
            }
        ), 'id'));
        if ($disposedIds) {
            require_once APPPATH . 'services/presentation/disposal_details.php';
            $slots = implode(',', array_fill(0, count($disposedIds), '?'));
            $disposals = $this->db->query("SELECT recent.* FROM (
                SELECT p.document_id,p.disposal_action,p.remarks,p.previous_status,p.disposed_at,
                    CONCAT_WS(' ',actor.first_name,actor.last_name) AS disposed_by_name,
                    ROW_NUMBER() OVER (PARTITION BY p.document_id ORDER BY p.id DESC) AS disposal_rank
                FROM disposals p JOIN $table d ON d.id=p.document_id
                LEFT JOIN users actor ON actor.id=p.disposed_by
                WHERE p.domain=? AND d.id IN ($slots) AND ($scope)
                ) recent WHERE disposal_rank=1", array_merge([$domain], $disposedIds))->result_array();
            foreach ($disposals as $disposal)
                $disposalsByDoc[$disposal['document_id']] = Disposal_details::recorded($disposal);
        }
        $signatoriesByDoc = [];
        if ($domain === 'softcopy') {
            require_once APPPATH . 'services/softcopy/signatory_reference_service.php';
            $signatoriesByDoc = (new Signatory_reference_service())
                ->current_for_documents(array_map('intval', array_column($rows, 'id')));
        }
        $output = [];
        foreach ($rows as $document) {
            $id = (int) $document['id'];
            $sections = [
                ...($domain === 'hardcopy' ? [[
                    'key' => 'borrow',
                    'title' => 'Borrow Details',
                    'description' => !empty($document['is_borrowed'])
                        ? 'Current external custody and return schedule' : 'Latest recorded external borrow',
                    'fields' => [
                        'External Borrower' => !empty($document['is_borrowed'])
                            ? ($document['borrower_name'] ?? '') : ($latestBorrowByDoc[$id]['borrower_name'] ?? 'Not borrowed'),
                        'Borrow Date' => !empty($document['is_borrowed'])
                            ? ($document['borrowed_on'] ?? '') : ($latestBorrowByDoc[$id]['borrowed_on'] ?? 'Not borrowed'),
                        'Expected Return Date' => !empty($document['is_borrowed'])
                            ? ($document['due_on'] ?? '') : ($latestBorrowByDoc[$id]['due_on'] ?? 'Not specified'),
                        'Borrow Status' => !empty($document['is_borrowed']) ? 'Borrowed' :
                            (!empty($latestBorrowByDoc[$id]) ? 'Returned' : 'Not borrowed')
                    ]
                ]] : []),
                ...($domain === 'hardcopy' ? [[
                    'key' => 'return',
                    'title' => 'Return Details',
                    'description' => 'Most recent confirmed hardcopy return',
                    'fields' => $returnsByDoc[$id] ?? [
                        'Returned By' => 'Not returned',
                        'Returned On' => 'Not returned',
                        'Returned Location' => 'Not returned',
                        'Confirmed By' => 'Not returned'
                    ]
                ]] : []),
                [
                    'key' => 'overview',
                    'title' => 'Overview',
                    'description' => 'Document information and ownership',
                    'fields' => ($domain === 'softcopy' ? ['Document Number' => $document['document_number'] ?? ''] : []) + [
                        'Created By' => $document['creator_name'],
                        'Created' => $document['created_at'],
                        'Modified' => $document['updated_at'],
                        'Record Version' => $document['version']
                    ]
                ]
            ];
            if ($domain === 'hardcopy') {
                $sections[] = [
                    'key' => 'storage',
                    'title' => 'Storage & Custody',
                    'description' => 'Physical storage hierarchy, holder and retention',
                    'fields' => [
                        'Area' => $document['area_name'] ?? '',
                        'Specific' => $document['specific_name'] ?? '',
                        'Asset' => $document['asset_name'] ?? '',
                        'Location' => $document['location_name'] ?? '',
                        'Sequence' => $document['sequence_number'] ?? '',
                        'Current Holder' => $document['holder_name'] ?? '',
                        'Days until disposal' => Retention_countdown::label(
                            $document['retention_enabled'] ?? 0,
                            $document['retention_end_date'] ?? NULL
                        )
                    ]
                ];
            } else {
                $sections[] = [
                    'key' => 'revision',
                    'title' => 'Revision & Classification',
                    'description' => 'Classification, document series and revision details',
                    'fields' => [
                        'Category / Folder' => $document['category_name'] ?? '',
                        'Series' => $document['series_number'] ?? '',
                        'Revision Level' => $document['new_revision_level'] ?? '',
                        'Effective Date' => $document['new_effective_date'] ?? '',
                        'Pages' => $document['page_number'] ?? '',
                        'Date Received' => $document['date_received'] ?? '',
                        'Date Released' => $document['date_released'] ?? ''
                    ]
                ];
                $fileFields = [];
                $links = [];
                foreach ($fileHistories[$id] ?? [] as $index => $file) {
                    $current = !empty($file['is_current']);
                    if (!$can('files', 'history') && !$current)
                        continue;
                    $stage = match ($file['stage'] ?? '') {
                        'final' => 'Final (Document Control)',
                        'locked' => 'Locked proposed file',
                        default => 'Proposed'
                    };
                    $metadata = [
                        ($current ? 'Current' : 'Superseded') . ' · ' . $stage,
                        'Uploaded by ' . trim($file['first_name'] . ' ' . $file['last_name']) . ' on ' . $file['created_at'],
                        number_format((int) $file['size']) . ' bytes · ' . $file['mime_type']
                    ];
                    if (!empty($file['locked_at'])) {
                        $lockedBy = trim(($file['locked_first_name'] ?? '') . ' ' . ($file['locked_last_name'] ?? ''));
                        $metadata[] = 'Locked on ' . $file['locked_at'] . ($lockedBy === '' ? '' : ' by ' . $lockedBy);
                    }
                    $fileFields[($index + 1) . '. ' . $file['original_name']] = implode("\n", $metadata);
                    // Locked files are a read-only preview; download/print stay with
                    // roles holding Download Locked Files (e.g. Document Control, admin).
                    $unlocked = empty($file['locked_at']) || $can('files', 'download_locked');
                    $extension = strtolower(pathinfo((string) $file['original_name'], PATHINFO_EXTENSION));
                    // Word/Excel are previewed as a PDF rendered from the preserved original.
                    $previewType = in_array($extension, ['docx', 'xlsx'], TRUE) ? 'application/pdf' : (string) $file['mime_type'];
                    $links[] = [
                        'label' => 'Download ' . $file['original_name'],
                        'url' => $can('files', 'download') && $current && $unlocked ? site_url('files/download/' . $file['id']) : '',
                        'pdf_url' => $can('files', 'download') && $current && $unlocked && in_array($extension, ['docx', 'xlsx'], TRUE)
                            ? site_url('files/download-pdf/' . $file['id']) : '',
                        'preview_url' => $can('files', 'view') && $current ? site_url('files/preview/' . $file['id']) : '',
                        'preview_type' => $previewType
                    ];
                }
                $sections[] = [
                    'key' => 'files',
                    'title' => 'Document Files',
                    'description' => 'Current approved file and revision history · latest 25',
                    'fields' => $fileFields,
                    'links' => $links,
                    'show_file_metadata' => TRUE,
                    'empty' => 'No document files available within your permissions.'
                ];
                // Optional; read-only, exactly as recorded with the current revision.
                $signatoryFields = [];
                foreach ($signatoriesByDoc[$id] ?? [] as $index => $signatory) {
                    $signatoryFields[($index + 1) . '. ' . $signatory['title']] =
                        $signatory['full_name'] . ' · ' . $signatory['position'];
                }
                if ($signatoryFields) {
                    $sections[] = [
                        'key' => 'signatories',
                        'title' => 'Signatories References',
                        'description' => 'Signatories recorded with the current revision',
                        'fields' => $signatoryFields
                    ];
                }
            }
            if ($document['status'] === 'disposed')
                array_splice($sections, 2, 0, [
                    [
                        'key' => 'disposal',
                        'title' => 'Disposal Details',
                        'fields' => $disposalsByDoc[$id] ?? []
                    ]
                ]);
            $sections[] = [
                'key' => 'requests',
                'title' => 'Related Requests',
                'description' => 'Document requests visible to your account · latest 25',
                'fields' => $requestsByDoc[$id] ?? [],
                'empty' => 'No related requests available within your permissions.'
            ];
            $sections[] = [
                'key' => 'approvals',
                'title' => 'Approval History',
                'description' => 'Workflow decisions for visible requests',
                'fields' => [],
                'events' => $approvalsByDoc[$id] ?? [],
                'empty' => 'No approval history available for these requests.'
            ];
            if ($domain === 'hardcopy' && $can('transfer', 'view'))
                $sections[] = [
                    'key' => 'borrows',
                    'title' => 'Borrow & Return History',
                    'description' => 'External hardcopy borrows and confirmed return locations',
                    'fields' => [],
                    'events' => $borrowsByDoc[$id] ?? [],
                    'empty' => 'No borrow history recorded for this hardcopy.'
                ];
            if ($domain === 'hardcopy' && $can('transfer', 'view'))
                $sections[] = [
                    'key' => 'transfers',
                    'title' => 'Transfer History',
                    'description' => 'Physical handoffs visible to your account · latest 25',
                    'fields' => [],
                    'events' => $transfersByDoc[$id] ?? [],
                    'empty' => 'No transfers available within your permissions.'
                ];
            $output[$id] = [
                'kind' => 'document',
                'domain' => $domain,
                'header' => [
                    'title' => (string) ($document['title'] ?? ''),
                    'status' => !empty($document['is_borrowed']) ? 'Borrowed' : (string) ($document['status'] ?? '')
                ],
                'sections' => $sections
            ];
        }
        return $output;
    }
}
