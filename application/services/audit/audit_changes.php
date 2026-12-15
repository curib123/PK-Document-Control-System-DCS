<?php
defined('BASEPATH') OR exit('No direct script access allowed');

require_once __DIR__ . '/audit_context.php';

/** Compare the values captured at the time of an activity, never today's live rows. */
final class Audit_changes
{
    public static function section(array $metadata): ?array
    {
        $before = $metadata['before'] ?? NULL;
        $after = $metadata['after'] ?? NULL;
        $section = ['key'=>'changes', 'title'=>'Changes', 'records'=>[]];
        if (!empty($metadata['snapshot_unavailable']) || !is_array($before) || !is_array($after)) {
            if (!isset($metadata['before']) && !isset($metadata['after']) && empty($metadata['snapshot_unavailable']))
                return NULL;
            return $section + ['empty'=>'The previous and current values could not both be recorded.'];
        }
        if (!$before && !$after && empty($metadata['truncated'])) return NULL;
        if (!empty($metadata['truncated']))
            $section['description'] = 'Partial record. Only changes with both snapshots available are shown.';

        foreach (array_keys($before + $after) as $key) {
            $old = $before[$key] ?? [];
            $new = $after[$key] ?? [];
            if (!is_array($old) || !is_array($new)) continue;
            if (!empty($metadata['truncated']) && (!$old || !$new)) continue;
            $table = explode(':', (string) $key, 2)[0];
            $allowed = $table === 'request_details' ? Audit_context::PROPOSAL : Audit_context::FIELDS;
            if ($table === 'organization_member')
                $allowed = ['name','job_title','department','reports_to','sort_order','profile_image'];
            if (str_starts_with($table, 'system_information_')) {
                $allowed = ['contact_name','phone','email','address','office_hours','organization_name',
                    'overview','organizational_structure','original_name','size','fingerprint'];
            }
            $fields = [];
            foreach (array_keys($old + $new) as $field) {
                if (!in_array($field, $allowed, TRUE) || in_array($field, ['id','version','created_at','updated_at'], TRUE))
                    continue;
                $from = $old[$field] ?? NULL;
                $to = $new[$field] ?? NULL;
                if ($from === $to || ((!$old || !$new) && ($from ?? $to) === '')) continue;
                $fields[] = [
                    'label'=>self::label($field),
                    'old'=>self::value($old, $field),
                    'new'=>self::value($new, $field)
                ];
            }
            if (!$fields) continue;
            $section['records'][] = [
                'key'=>(string) $key,
                'record'=>self::record_label((string) $key),
                'operation'=>!$old ? 'Added' : (!$new ? 'Removed' : 'Updated'),
                'fields'=>$fields
            ];
        }
        $section['empty'] = 'No changes to tracked fields.';
        return $section;
    }

    public static function record_label(string $key): string
    {
        [$table, $id] = array_pad(explode(':', $key, 2), 2, '');
        $label = [
            'specifics'=>'Specific location', 'assets'=>'Asset', 'areas'=>'Area', 'locations'=>'Location',
            'users'=>'User', 'roles'=>'Role', 'requests'=>'Request', 'files'=>'File',
            'hardcopy_documents'=>'Hardcopy', 'softcopy_documents'=>'Softcopy',
            'external_documents'=>'External document', 'scanned_documents'=>'Scanned document',
            'organization_member'=>'Organization member', 'system_information_contact'=>'Contact',
            'system_information_about'=>'About Us', 'system_information_user_guide'=>'User Guide',
            'system_information_dfd'=>'DFD'
        ][$table] ?? self::label($table);
        return $label . ($id === '' ? '' : ' #' . $id);
    }

    private static function label(string $name): string
    {
        if ($name === 'original_name') return 'File name';
        if ($name === 'size') return 'Size in bytes';
        return preg_replace('/\bId\b/', 'ID', ucwords(str_replace('_', ' ', $name)));
    }

    private static function value(array $record, string $field): string
    {
        if (!array_key_exists($field, $record)) return '—';
        $value = $record[$field];
        if ($value === NULL) return 'Not set';
        if ($value === '') return '(empty)';
        if ($field === 'active') return $value ? 'Active' : 'Inactive';
        if (is_bool($value) || in_array($field, ['is_default', 'retention_enabled', 'require_password_change'], TRUE))
            return $value ? 'Yes' : 'No';
        return is_scalar($value) ? (string) $value : 'Unavailable';
    }
}
