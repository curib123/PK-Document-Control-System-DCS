<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/audit_changes.php';

/** Use the recorded snapshots, never the current state of an affected document. */
final class Audit_describer
{
    public const TYPES = [
        '' => 'All types', 'changes' => 'With field changes', 'actions' => 'Exclude page views',
        'views' => 'Page views', 'auth' => 'Sign-in and security', 'requests' => 'Requests and approvals',
        'documents' => 'Documents', 'files' => 'File access', 'places' => 'Places and categories',
        'system' => 'System Information', 'admin' => 'Administration', 'other' => 'Other activity'
    ];

    private const AREAS = [
        'softcopy'=>'Softcopy', 'hardcopy'=>'Hardcopy', 'external'=>'External', 'scanned'=>'Scanned',
        'hardcopy-transfer'=>'Hardcopy transfer', 'hardcopy-disposal'=>'Disposal',
        'hardcopy-borrow'=>'Hardcopy borrow',
        'hardcopy-return'=>'Hardcopy return',
        'document-assign'=>'Document assignment', 'access-grant'=>'Document access',
        'dashboard'=>'Dashboard', 'my-requests'=>'My Requests', 'my-tasks'=>'My Tasks',
        'softcopy-categories'=>'Softcopy category', 'external-categories'=>'External category',
        'scanned-categories'=>'Scanned category', 'area'=>'Area', 'specific'=>'Specific location',
        'location'=>'Location', 'subsidiary'=>'Subsidiary', 'asset'=>'Asset', 'users'=>'User account',
        'roles'=>'Role', 'workflows'=>'Approval workflow', 'backups'=>'Backups', 'audit'=>'Activity Logs',
        'document-assignments'=>'Document assignments', 'system-information'=>'System Information',
        'admin/system-information'=>'Manage System Information', 'organization'=>'Organizational structure',
        'user-guide'=>'User Guide', 'dfd'=>'DFD', 'contact'=>'Contact Us', 'about'=>'About Us',
        'user-assigned-documents'=>'Assigned documents'
    ];

    private static function area(string $slug): string
    {
        $label = self::AREAS[$slug] ?? self::AREAS[basename($slug)] ??
            ucfirst(str_replace(['-', '_', '/'], ' ', $slug));
        if (str_starts_with($slug, 'documents/')) $label .= ' documents';
        if (str_starts_with($slug, 'my-requests/')) $label .= ' requests';
        if (str_starts_with($slug, 'my-tasks/')) $label .= ' tasks';
        return $label;
    }

    public static function type(string $action): string
    {
        if (str_contains($action, 'system-information/') && !str_starts_with($action, 'view/')) return 'system';
        return match (explode('/', $action)[0]) {
            'view' => 'views',
            'auth', 'change-password' => 'auth',
            'my-requests', 'my-tasks' => 'requests',
            'documents' => 'documents',
            'files' => 'files',
            'places' => 'places',
            'admin', 'hardcopy_location_bulk_assigned', 'softcopy_category_bulk_assigned' => 'admin',
            default => 'other'
        };
    }

    private static function title(string $action, array $meta, string $operation, bool $failed): string
    {
        if (str_starts_with($action, 'view/')) return 'Viewed ' . self::area(substr($action, 5) ?: 'home');
        $verb = $failed ? 'Save' : ($operation ?: 'Saved');
        if (preg_match('#^(?:admin/)?system-information/([a-z-]+)/save$#', $action, $x))
            return $verb . ' ' . ($x[1] === 'contact' ? 'contact' : self::area($x[1]));
        if (preg_match('#^system-information/([a-z-]+)/pdf$#', $action, $x))
            return 'Opened ' . self::area($x[1]) . ' PDF';
        if (preg_match('#^documents/(\w+)/(hard-delete|dispose|direct|save)$#', $action, $x)) {
            $verb = ['hard-delete'=>'Permanently deleted', 'dispose'=>'Disposed of'][$x[2]] ?? $verb;
            return $verb . ' ' . $x[1] . ' document' . ($x[2] === 'direct' ? ' directly' : '');
        }
        if (preg_match('#^my-(?:tasks|requests)/([\w-]+)/(decide|submit|save-and-submit|save|delete|cancel)$#', $action, $x)) {
            $decision = $meta['input']['decision'] ?? '';
            $verbs = ['approved'=>'Approved', 'rejected'=>'Rejected', 'returned'=>'Returned'];
            $requestVerb = [
                'decide'=>is_string($decision) ? ($verbs[$decision] ?? 'Reviewed') : 'Reviewed',
                'submit'=>'Submitted', 'save-and-submit'=>'Submitted', 'save'=>'Saved draft',
                'delete'=>'Deleted draft', 'cancel'=>'Cancelled'
            ][$x[2]];
            return $requestVerb . ' ' . strtolower(self::area($x[1])) . ' request';
        }
        if (preg_match('#^places/([\w-]+)/(save|deactivate)$#', $action, $x))
            return ($x[2] === 'deactivate' ? 'Deactivated' : $verb) . ' ' . strtolower(self::area($x[1]));
        $map = [
            'auth/login'=>'Signed in', 'auth/logout'=>'Signed out', 'change-password'=>'Changed password',
            'admin/system-information/organization/add'=>'Added organization member',
            'admin/system-information/organization/edit'=>'Edited organization member',
            'admin/system-information/organization/move'=>'Moved organization member',
            'admin/system-information/organization/remove'=>'Removed organization member',
            'files/preview'=>'Previewed document', 'files/preview-content'=>'Previewed document',
            'files/review'=>'Viewed request file', 'files/review-content'=>'Opened request file in Office',
            'files/review-open'=>'Opened request file', 'files/review-download'=>'Downloaded request file',
            'files/review-download-pdf'=>'Downloaded request PDF', 'files/download'=>'Downloaded document',
            'files/revision-template'=>'Downloaded revision template', 'files/download-pdf'=>'Downloaded PDF',
            'files/download-external'=>'Downloaded external document', 'files/print'=>'Opened print preview',
            'files/print-content'=>'Printed document', 'admin/users/save'=>$verb . ' user account',
            'admin/roles/save'=>$verb . ' role', 'admin/workflows/clone'=>'Copied approval workflow',
            'admin/workflows/publish'=>'Published approval workflow', 'admin/workflows/step/save'=>'Saved approval step',
            'admin/workflows/step/move'=>'Reordered approval steps', 'admin/backups/cleanup'=>'Cleaned up old backups',
            'admin/backups/restore'=>'Restored system from backup',
            'admin/document-assignments/location'=>'Assigned documents by location',
            'hardcopy_location_bulk_assigned'=>'Assigned hardcopies by location',
            'softcopy_category_bulk_assigned'=>'Assigned softcopies by category',
            'my-tasks/hardcopy-transfer/accept'=>'Accepted hardcopy transfer',
            'my-tasks/hardcopy-transfer/dispatch'=>'Dispatched hardcopy transfer'
        ];
        return $map[$action] ?? ucfirst(str_replace(['-', '_', '/'], ' ', $action));
    }

    public static function present(array $entry): array
    {
        $meta = $entry['metadata'];
        $changes = Audit_changes::section($meta);
        $records = $changes['records'] ?? [];
        $failed = $entry['status'] === 'failed';
        $action = $entry['action'];
        $target = $entry['subject'] ?: ($records[0]['key'] ?? '');
        $old = is_array($meta['before'] ?? NULL) ? $meta['before'] : [];
        $new = is_array($meta['after'] ?? NULL) ? $meta['after'] : [];
        if ($target === '') $target = (string) array_key_first($new + $old);
        $operation = ($records[0]['key'] ?? NULL) === $target ? $records[0]['operation'] : '';
        $title = self::title($action, $meta, $operation, $failed);
        if ($failed) $title = $action === 'auth/login' ? 'Sign-in failed' : 'Failed attempt · ' . $title;
        $name = '';
        foreach (['reference','title','contact_name','name','asset_number','document_number','original_name','username'] as $field) {
            $value = $new[$target][$field] ?? $old[$target][$field] ?? NULL;
            if (is_string($value) && trim($value) !== '') { $name = trim($value); break; }
        }
        if ($name === '' && is_string($meta['title'] ?? NULL)) $name = $meta['title'];
        $count = 0;
        foreach ($records as $record) $count += count($record['fields']);
        return [
            'title'=>$title, 'target'=>$target, 'label'=>Audit_changes::record_label($target), 'name'=>$name,
            'reason'=>$failed && is_string($meta['reason'] ?? NULL) ? $meta['reason'] : '',
            'changes'=>$changes, 'count'=>$count
        ];
    }
}
