<?php
defined('BASEPATH') OR exit('No direct script access allowed');

final class System_information_service
{
    public const SECTIONS = [
        'contact' => 'Contact Us', 'about' => 'About Us',
        'user-guide' => 'User Guide', 'dfd' => 'DFD (Data Flow Diagram)'
    ];
    // Label, character limit and input type are shared by the editor and validation.
    public const FIELDS = [
        'contact' => [
            'contact_name' => ['Contact person or office', 150, 'text'],
            'email' => ['Email', 254, 'email'],
            'phone' => ['Phone', 80, 'tel'],
            'office_hours' => ['Office hours', 150, 'text'],
            'address' => ['Address', 500, 'textarea']
        ],
        'about' => [
            'organization_name' => ['Organization name', 180, 'text'],
            'overview' => ['Organization information', 4000, 'textarea'],
            'organizational_structure' => ['Structure notes (optional)', 8000, 'textarea']
        ]
    ];
    private const PREFIX = 'system_information.';
    private $db;
    private File_service $files;

    public function __construct()
    {
        require_once APPPATH . 'services/files/file_service.php';
        $this->db = get_instance()->db;
        $this->files = new File_service();
    }

    public function sections(?string $only = NULL): array
    {
        $sections = [];
        if ($only !== NULL && !isset(self::SECTIONS[$only])) return [];
        $keys = array_map(static fn($key) => self::PREFIX . $key, $only === NULL ? array_keys(self::SECTIONS) : [$only]);
        $rows = $this->db->where_in('setting_key', $keys)->get('settings')->result_array();
        foreach ($rows as $row) {
            $section = substr($row['setting_key'], strlen(self::PREFIX));
            $value = json_decode($row['value'], TRUE, 16, JSON_THROW_ON_ERROR);
            $sections[$section] = [
                'version' => (int) $row['version'],
                'content' => $this->content($section, $value),
                'updated_at' => $row['updated_at']
            ];
        }
        return $sections;
    }

    private function file(string $section, int $id): ?array
    {
        if (!$id || isset(self::FIELDS[$section]) || !isset(self::SECTIONS[$section])) return NULL;
        return $this->db->get_where('files', [
            'id'=>$id, 'domain'=>'system', 'purpose'=>$section, 'status'=>'approved',
            'extension'=>'pdf', 'mime_type'=>'application/pdf'
        ])->row_array() ?: NULL;
    }

    /** Only public text and file metadata go to pages or activity logs. */
    private function content(string $section, array $value): array
    {
        if ($section === 'contact') {
            // Existing installations store one flat contact. Keep it as the first entry on the next save.
            $contacts = [];
            foreach ($value['entries'] ?? [1 => $value] as $id => $entry) {
                $details = array_intersect_key($entry, self::FIELDS['contact']);
                if ($details) $contacts[$id] = $details;
            }
            ksort($contacts, SORT_NUMERIC);
            return $contacts;
        }
        if (isset(self::FIELDS[$section])) return array_intersect_key($value, self::FIELDS[$section]);
        $file = $this->file($section, (int) ($value['file_id'] ?? 0));
        return $file ? array_intersect_key($file, array_flip(['original_name','size','fingerprint'])) : [];
    }

    public function published_pdf(string $section): ?array
    {
        if (!in_array($section, ['dfd','user-guide'], TRUE)) return NULL;
        $row = $this->db->get_where('settings', ['setting_key'=>self::PREFIX . $section])->row_array();
        $value = json_decode($row['value'] ?? '{}', TRUE);
        $file = $this->file($section, (int) ($value['file_id'] ?? 0));
        if ($file) $this->files->require_stored_file($file);
        return $file;
    }

    private function text(string $section, array $post): array
    {
        $value = [];
        foreach (self::FIELDS[$section] as $key => [$label, $max, $type]) {
            $input = $post[$key] ?? '';
            if (!is_string($input) || !mb_check_encoding($input, 'UTF-8'))
                throw new DomainException("Enter valid text for $label.");
            $text = trim(str_replace(["\r\n", "\r"], "\n", $input));
            if ($text === '') continue;
            if (mb_strlen($text) > $max || ($type !== 'textarea' && str_contains($text, "\n")))
                throw new DomainException("$label must be at most $max characters and fit the indicated format.");
            if ($type === 'email' && !filter_var($text, FILTER_VALIDATE_EMAIL))
                throw new DomainException('Enter a valid email address.');
            if ($type === 'tel' && !preg_match('/[0-9]/', $text))
                throw new DomainException('Enter a valid phone number.');
            $value[$key] = $text;
        }
        return $value;
    }

    /** Change one contact under the section lock. Never reuse a removed contact's activity ID. */
    private function change_contact(array $contacts, int $nextId, array $post, bool $remove): array
    {
        $target = $post['contact_id'] ?? NULL;
        // A form opened before the upgrade can only refer to the sole published contact.
        if ($target === NULL && !$remove && count($contacts) <= 1)
            $target = $contacts ? (string) array_key_first($contacts) : 'new';
        if ($target === 'new' && !$remove) {
            $id = $nextId++;
        } elseif (is_string($target) && isset($contacts[$target])) {
            $id = (int) $target;
        } else {
            throw new DomainException('Choose a published contact.');
        }
        if ($remove) {
            unset($contacts[$id]);
        } else {
            $entry = $this->text('contact', $post) + array_diff_key($contacts[$id] ?? [], $post);
            if (!$entry) throw new DomainException('Enter at least one contact detail.');
            foreach ($contacts as $otherId => $other) {
                if ($otherId !== $id && count($entry) === count($other) && !array_diff_assoc($entry, $other))
                    throw new DomainException('These contact details are already published.');
            }
            $contacts[$id] = $entry;
        }
        return [['entries'=>$contacts, 'next_id'=>$nextId], $id];
    }

    /** Lock only this section. A stale editor must never retire a newer publication. */
    public function save(string $section, array $post, array $upload, int $actorId): array
    {
        if (!isset(self::SECTIONS[$section])) throw new DomainException('Unknown information section.');
        $text = isset(self::FIELDS[$section]);
        $remove = ($post['remove'] ?? '') === '1';
        $value = [];
        $key = self::PREFIX . $section;
        $oldFile = 0;
        $this->files->last_storage = '';
        if (!$this->db->trans_begin()) throw new RuntimeException('Could not start an information update.');
        try {
            $row = $this->db->query('SELECT value, version FROM settings WHERE setting_key=? FOR UPDATE', [$key])->row_array();
            if (!$row || (string) $row['version'] !== ($post['version'] ?? NULL))
                throw new DomainException('This section has changed. Refresh and review the latest version.');
            $previous = json_decode($row['value'], TRUE, 16, JSON_THROW_ON_ERROR);
            $before = $this->content($section, $previous);
            if ($section === 'contact') {
                $nextId = max((int) ($previous['next_id'] ?? 1), (int) array_key_last($before) + 1);
                [$value, $contactId] = $this->change_contact($before, $nextId, $post, $remove);
            } elseif ($text) {
                // Missing form keys keep the previous value. A submitted blank clears that field.
                $value = $this->text($section, $post) + array_diff_key($before, $post);
            } else {
                $oldFile = (int) ($previous['file_id'] ?? 0);
                if ($remove) {
                    if (!$oldFile || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)
                        throw new DomainException('Choose either removal or replacement of the current PDF.');
                } else {
                    $value['file_id'] = $this->files->publish_information_pdf($section, $actorId, $upload);
                }
                if ($oldFile) {
                    $this->db->where(['id'=>$oldFile, 'domain'=>'system', 'purpose'=>$section, 'status'=>'approved'])
                        ->update('files', ['status'=>$remove ? 'deleted' : 'superseded']);
                }
            }
            $after = $this->content($section, $value);
            if (!$text && !$remove && !$after) throw new RuntimeException('The uploaded PDF is unavailable.');
            $this->db->where('setting_key', $key)->update('settings', [
                'value'=>json_encode((object) $value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'version'=>(int) $row['version'] + 1
            ]);
            if (!$this->db->trans_status() || !$this->db->trans_commit())
                throw new RuntimeException('Could not publish system information.');
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            if ($this->files->last_storage !== '') $this->files->discard_storage($this->files->last_storage);
            throw $error;
        }
        if ($oldFile) $this->files->cleanup_retired(0, $oldFile, ['deleted','superseded'], 'system');
        $record = 'system_information_' . str_replace('-', '_', $section);
        if (isset($contactId)) {
            $record .= ':' . $contactId;
            $before = $before[$contactId] ?? [];
            $after = $after[$contactId] ?? [];
        }
        return ['before'=>[$record=>$before], 'after'=>[$record=>$after]];
    }
}
