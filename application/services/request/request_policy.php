<?php
final class Request_policy
{
    public const REVISION_TEMPLATE = 'softcopy_revision_template';
    public const REVISION_TEMPLATE_ACTION = 'request_revision_template';
    public const REVISION_TEMPLATE_LABEL = 'Request Template for Revision';
    public const HANDOFF_LABEL = 'Physical Transfer Handoff';
    public const ACTION_LABELS = [
        'softcopy_create' => 'Create Softcopy Document',
        'softcopy_revise' => 'Revise Softcopy Document',
        'softcopy_cancel' => 'Cancel Softcopy Document',
        self::REVISION_TEMPLATE => self::REVISION_TEMPLATE_LABEL,
        'external_create' => 'Create External Document',
        'external_revise' => 'Revise External Document',
        'scanned_create' => 'Upload Scanned Document',
        'scanned_update' => 'Update Scanned Document',
        'scanned_delete' => 'Delete Scanned Document',
        'scanned_category_create' => 'Create Scanned Category',
        'hardcopy_create' => 'Create Hardcopy Document',
        'hardcopy_update' => 'Update Hardcopy Document',
        'transfer' => 'Transfer Hardcopy Document',
        'hardcopy_borrow' => 'Borrow Hardcopy Documents',
        'hardcopy_return' => 'Return Borrowed Hardcopy Documents',
        'disposal' => 'Dispose Document',
        'access' => 'Request Document Access',
        'assignment' => 'Request Document Assignment'
    ];

    public static function deletable(?array $request, int $actor): bool
    {
        return $request && (int) $request['requested_by'] === $actor &&
            $request['status'] === 'cancelled' && empty($request['submitted_at']) &&
            empty($request['workflow_version_id']) && empty($request['snapshot']) &&
            empty($request['current_node']) && empty($request['result']);
    }

    public static function module(string $type): string
    {
        $modules = [
            'softcopy_create' => 'softcopy',
            'softcopy_revise' => 'softcopy',
            'softcopy_cancel' => 'softcopy',
            self::REVISION_TEMPLATE => 'softcopy',
            'scanned_create' => 'scanned_documents',
            'scanned_update' => 'scanned_documents',
            'scanned_delete' => 'scanned_documents',
            'scanned_category_create' => 'scanned_categories',
            'external_create' => 'external_documents',
            'external_revise' => 'external_documents',
            'hardcopy_create' => 'hardcopy',
            'hardcopy_update' => 'hardcopy',
            'transfer' => 'transfer',
            'hardcopy_borrow' => 'transfer',
            'hardcopy_return' => 'transfer',
            'assignment' => 'assignment',
            'access' => 'access',
            'disposal' => 'disposal'
        ];
        if (!isset($modules[$type]))
            throw new DomainException('Unsupported request type.');
        return $modules[$type];
    }

    public static function revision_template_dco_role($db, array $graph): int
    {
        $role = $db->select('id')->get_where('roles', [
            'name' => 'Document Control Officer', 'active' => 1
        ])->row_array();
        $roleId = (int) ($role['id'] ?? 0);
        $steps = $graph['steps'] ?? [];
        $approver = $steps[count($steps) - 1]['approver'] ?? [];
        if (!$roleId || ($approver['type'] ?? '') !== 'role' || (int) ($approver['value'] ?? 0) !== $roleId)
            throw new DomainException('Template requests must end with the Document Control Officer role.');
        return $roleId;
    }

    public static function validate_revision_template_expiry($value): string
    {
        $timezone = new DateTimeZone('Asia/Manila');
        $date = is_string($value) && preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}\z/', $value)
            ? DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $value, $timezone) : FALSE;
        $now = new DateTimeImmutable('now', $timezone);
        if (!$date || $date->format('Y-m-d\\TH:i') !== $value || $date <= $now || $date > $now->modify('+1 day')) {
            throw new DomainException('Choose a download expiry within the next 24 hours.');
        }
        return $date->format('Y-m-d H:i:s');
    }

    public static function revision_template_expired(?string $expiresOn): bool
    {
        if ($expiresOn === NULL || trim($expiresOn) === '')
            return TRUE;
        $timezone = new DateTimeZone('Asia/Manila');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $expiresOn, $timezone);
        if (!$date && preg_match('/\\A\\d{4}-\\d{2}-\\d{2}\\z/', $expiresOn))
            $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $expiresOn . ' 23:59:59', $timezone);
        return !$date || $date <= new DateTimeImmutable('now', $timezone);
    }

    public static function editable(?array $request, int $actor, string $type, array $post): void
    {
        if (
            !$request || (int) $request['requested_by'] !== $actor || $request['type'] !== $type ||
            !in_array($request['status'], ['draft', 'returned'], TRUE)
        )
            throw new DomainException('Only your matching draft or returned request can be edited.');
        if (isset($post['version']) && $post['version'] !== '' && (int) $post['version'] !== (int) $request['version'])
            throw new DomainException('This request changed in another session. Refresh before editing.');
    }
}
