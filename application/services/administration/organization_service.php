<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once __DIR__ . '/organization_tree.php';

final class Organization_service
{
    private const SETTING = 'system_information.about';
    private const TABLE = 'organization_members';
    public const FIELDS = ['name'=>['Full name',150], 'job_title'=>['Job position',150], 'department'=>['Department',120]];
    private $db;

    public function __construct()
    {
        $this->db = get_instance()->db;
    }

    private function revision(bool $lock = FALSE): array
    {
        $query = $this->db->query('SELECT version, updated_at FROM settings WHERE setting_key=?' .
            ($lock ? ' FOR UPDATE' : ''), [self::SETTING]);
        if (!$query || !($row = $query->row_array())) throw new RuntimeException('About Us is unavailable.');
        return ['version'=>(int)$row['version'], 'updated_at'=>date('M j, Y', strtotime($row['updated_at']))];
    }

    private function members(): array
    {
        $result = $this->db->select('id,manager_id,sort_order,name,job_title,department,photo_key')
            ->order_by('sort_order, id')->get(self::TABLE);
        if (!$result) throw new RuntimeException('Could not load organizational members.');
        $members = [];
        foreach ($result->result_array() as $row) {
            $row['id'] = (int)$row['id'];
            $row['manager_id'] = $row['manager_id'] === NULL ? NULL : (int)$row['manager_id'];
            $row['sort_order'] = (int)$row['sort_order'];
            $members[$row['id']] = $row;
        }
        return $members;
    }

    public function chart(?string $known = NULL): array
    {
        $revision = $this->revision();
        if ($known === (string)$revision['version']) return $revision;
        $members = $this->members();
        Organization_tree::validate($members);
        return $revision + ['members'=>array_values($members)];
    }

    public function photo(int $id, string $key): ?string
    {
        if (!preg_match('/^[a-f0-9]{16}$/D', $key)) return NULL;
        $row = $this->db->select('photo')->get_where(self::TABLE, ['id'=>$id, 'photo_key'=>$key])->row_array();
        return $row['photo'] ?? NULL;
    }

    private static function id($value, bool $optional = FALSE): ?int
    {
        if ($optional && $value === '') return NULL;
        if (!is_string($value) || !preg_match('/^[1-9][0-9]{0,9}$/D', $value) || (int)$value > 4294967295)
            throw new DomainException('Choose a valid member, manager and position.');
        return (int)$value;
    }

    /** The editor crops and resizes camera photos before sending a small JPEG thumbnail. */
    private static function thumbnail(array $file): ?string
    {
        if (!$file || ($file['error'] ?? NULL) === UPLOAD_ERR_NO_FILE) return NULL;
        $path = $file['tmp_name'] ?? NULL;
        if (($file['error'] ?? NULL) !== UPLOAD_ERR_OK || !is_string($path) || !is_uploaded_file($path)
            || filesize($path) > 262144) throw new DomainException('Choose a smaller profile image.');
        $bytes = file_get_contents($path);
        $info = $bytes ? @getimagesizefromstring($bytes) : FALSE;
        if (!$info || $info[2] !== IMAGETYPE_JPEG || $info[0] < 1 || $info[1] < 1 ||
            max($info[0], $info[1]) > 512 || !str_ends_with($bytes, "\xFF\xD9") ||
            !str_contains($bytes, "\xFF\xDA") || (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes) !== 'image/jpeg')
            throw new DomainException('Choose a valid profile image.');
        return $bytes;
    }

    private static function fields(array $post): array
    {
        $values = [];
        foreach (self::FIELDS as $field=>[$label,$limit]) {
            $value = $post[$field] ?? NULL;
            if (!is_string($value) || !mb_check_encoding($value,'UTF-8') || trim($value) === '' ||
                mb_strlen(trim($value)) > $limit || preg_match('/[\x00-\x1f\x7f]/u', $value))
                throw new DomainException("Enter a valid $label of up to $limit characters.");
            $values[$field] = trim($value);
        }
        return $values;
    }

    private static function snapshot(array $members, array $ids): array
    {
        $records = [];
        foreach ($ids as $id) {
            if (!isset($members[$id])) continue;
            $row = $members[$id];
            $manager = $members[$row['manager_id']] ?? NULL;
            $records['organization_member:' . $id] = array_intersect_key($row, self::FIELDS) + [
                'reports_to'=>$manager ? $manager['name'] . ' (#' . $manager['id'] . ')' : 'Top level',
                'sort_order'=>$row['sort_order'], 'profile_image'=>$row['photo_key'] ?: 'Default avatar'
            ];
        }
        return $records;
    }

    public function change(string $action, array $post, array $upload): array
    {
        if (!in_array($action, ['add','edit','move','remove'], TRUE)) throw new DomainException('Unknown action.');
        $adding = $action === 'add';
        $removing = $action === 'remove';
        $id = $adding ? NULL : self::id($post['id'] ?? NULL);
        $manager = $removing ? NULL : self::id($post['manager_id'] ?? NULL, TRUE);
        $before = $removing ? NULL : self::id($post['before_id'] ?? '', TRUE);
        $values = ($adding || $action === 'edit') ? self::fields($post) : [];
        $image = self::thumbnail($upload);
        $clear = ($post['remove_photo'] ?? '') === '1';
        if (($image !== NULL && $clear) || (!$values && ($image !== NULL || $clear)))
            throw new DomainException('Choose either a new image or the default avatar in the member editor.');

        if (!$this->db->trans_begin()) throw new RuntimeException('Could not start a chart update.');
        try {
            // Serialize the entire tree so concurrent moves cannot form a cycle.
            $revision = $this->revision(TRUE);
            if (($post['version'] ?? NULL) !== (string)$revision['version'])
                throw new DomainException('The chart changed. Review the latest chart and try again.', 409);
            $old = $this->members();
            if (!$adding && !isset($old[$id])) throw new DomainException('This member is unavailable.');
            if ($image !== NULL) {
                $this->db->set('photo', "UNHEX('" . bin2hex($image) . "')", FALSE);
                $values['photo_key'] = substr(hash('sha256', $image), 0, 16);
            } elseif ($clear) {
                $values['photo'] = $values['photo_key'] = NULL;
            }
            $working = $old;
            if ($adding) {
                if (!$this->db->insert(self::TABLE, $values + ['sort_order'=>1]))
                    throw new RuntimeException('Could not add member.');
                $id = (int)$this->db->insert_id();
                $working[$id] = ['id'=>$id,'manager_id'=>NULL,'sort_order'=>0];
            } elseif ($action === 'edit') {
                if (!$this->db->update(self::TABLE, $values, ['id'=>$id]))
                    throw new RuntimeException('Could not edit member.');
            }
            $changes = Organization_tree::changes($working, $id, $manager, $before, $removing);
            if ($changes) $this->db->update_batch(self::TABLE, $changes, 'id');
            if ($removing) $this->db->delete(self::TABLE, ['id'=>$id]);
            $this->db->update('settings', ['version'=>$revision['version'] + 1], ['setting_key'=>self::SETTING]);
            if (!$this->db->trans_status()) throw new RuntimeException('Could not update the reporting hierarchy.');
            $chart = $this->chart();
            $new = array_column($chart['members'], NULL, 'id');
            $ids = [$id];
            if ($removing) {
                foreach ($old as $report)
                    if ($report['manager_id'] === $id) $ids[] = $report['id'];
            }
            $audit = ['before'=>self::snapshot($old, $ids), 'after'=>self::snapshot($new, $ids)];
            if (!$this->db->trans_commit()) throw new RuntimeException('Could not publish the chart.');
            return ['id'=>$id, 'chart'=>$chart, 'audit'=>$audit];
        } catch (Throwable $error) {
            $this->db->trans_rollback();
            throw $error;
        }
    }
}
