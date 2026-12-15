<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Per-day valid JSON-array audit files, outside public/, never database rows.
 * Records only action metadata, never passwords, request bodies or attachments.
 *
 * Each day is a pretty-printed JSON array. New entries are appended in place
 * (cost is proportional to the entry, not to the day's history) while holding
 * the same exclusive .audit.lock that readers, backups and retention honour.
 * The file is a complete valid array before and after every append.
 */
class Audit_file
{
    /** Closing bracket every file written by this class ends with. */
    private const TAIL = "\n]\n";
    /** Largest damaged/unusual file inspected in memory before it is quarantined. */
    private const MAX_RECOVERY_BYTES = 67108864;

    public function append($actorId, $action, $subject = NULL, $meta = [], $status = 'success')
    {
        $dir = PK_ROOT . '/storage/audit';
        if (!is_dir($dir) && !mkdir($dir, 0700, TRUE))
            return FALSE;
        $zone = new DateTimeZone('Asia/Manila');
        $now = new DateTimeImmutable('now', $zone);
        $path = $dir . '/' . $now->format('Y-m-d') . '.json';
        if (is_link($path))
            return FALSE;
        // CodeIgniter only honors forwarding headers from configured proxies.
        $ci = function_exists('get_instance') ? get_instance() : NULL;
        $ip = isset($ci->input) ? $ci->input->ip_address() : ($_SERVER['REMOTE_ADDR'] ?? NULL);
        $entry = [
            'timestamp' => $now->format(DATE_ATOM),
            'actor_id' => (int) $actorId,
            'ip_address' => $ip !== '0.0.0.0' && filter_var($ip, FILTER_VALIDATE_IP) ? $ip : NULL,
            'action' => substr((string) $action, 0, 120),
            'subject' => $subject === NULL ? NULL : (string) $subject,
            'status' => in_array($status, ['success', 'failed'], TRUE) ? $status : 'failed',
            'metadata' => is_array($meta) ? $meta : []
        ];
        $block = $this->render($entry);
        if ($block === FALSE)
            return FALSE;
        $lock = fopen($dir . '/.audit.lock', 'c');
        if (!$lock)
            return FALSE;
        try {
            if (!flock($lock, LOCK_EX))
                return FALSE;
            $result = $this->append_in_place($path, $block);
            if ($result !== NULL)
                return $result;
            // The file is empty of structure we can extend safely: rebuild it.
            return $this->rebuild($dir, $path, $entry);
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** One array element, indented exactly as JSON_PRETTY_PRINT indents a top-level array. */
    private function render(array $entry)
    {
        $json = json_encode($entry, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        return $json === FALSE ? FALSE : preg_replace('/^/m', '    ', $json);
    }

    /**
     * @return bool|null TRUE/FALSE when the append was attempted; NULL when the
     *                   existing file is not in the append-friendly shape.
     */
    private function append_in_place(string $path, string $block): ?bool
    {
        $handle = @fopen($path, 'c+b');
        if (!$handle)
            return FALSE;
        try {
            $size = (int) (fstat($handle)['size'] ?? 0);
            $tailLength = strlen(self::TAIL);
            if ($size === 0) {
                @chmod($path, 0600);
                return $this->write_at($handle, 0, "[\n" . $block . self::TAIL, '');
            }
            // "[\n" + at least "{}" + "\n]\n"
            if ($size < $tailLength + 4 || fseek($handle, 0) !== 0 || fread($handle, 2) !== "[\n")
                return NULL;
            if (fseek($handle, $size - $tailLength) !== 0 || fread($handle, $tailLength) !== self::TAIL)
                return NULL;
            return $this->write_at($handle, $size - $tailLength, ",\n" . $block . self::TAIL, self::TAIL);
        } finally {
            fclose($handle);
        }
    }

    /** Write one buffer; on any failure put the previous closing bracket back. */
    private function write_at($handle, int $offset, string $data, string $restore): bool
    {
        if (fseek($handle, $offset) === 0) {
            $written = fwrite($handle, $data);
            if ($written === strlen($data) && fflush($handle))
                return TRUE;
        }
        if (@ftruncate($handle, $offset) && fseek($handle, $offset) === 0 && $restore !== '') {
            fwrite($handle, $restore);
            fflush($handle);
        }
        return FALSE;
    }

    /**
     * Slow path for a file this class did not format (or that was damaged).
     * A valid array in any layout is kept and re-written; anything else is
     * set aside intact so audit logging keeps working for the rest of the day.
     */
    private function rebuild(string $dir, string $path, array $entry): bool
    {
        $entries = [];
        $size = @filesize($path);
        if ($size) {
            $decoded = $size <= self::MAX_RECOVERY_BYTES
                ? json_decode((string) @file_get_contents($path), TRUE) : NULL;
            if (is_array($decoded) && ($decoded === [] || array_keys($decoded) === range(0, count($decoded) - 1))) {
                $entries = $decoded;
            } else {
                $aside = $path . '.damaged-' . date('YmdHis') . '-' . bin2hex(random_bytes(3));
                if (!@rename($path, $aside))
                    return FALSE;
                if (function_exists('log_message'))
                    log_message('error', 'Audit file was unreadable and was set aside as ' . basename($aside) . '.');
            }
        }
        $entries[] = $entry;
        $parts = [];
        foreach ($entries as $item) {
            $block = $this->render((array) $item);
            if ($block === FALSE)
                return FALSE;
            $parts[] = $block;
        }
        $contents = "[\n" . implode(",\n", $parts) . self::TAIL;
        $temp = tempnam($dir, '.audit-');
        if (!$temp)
            return FALSE;
        try {
            if (file_put_contents($temp, $contents) !== strlen($contents))
                return FALSE;
            chmod($temp, 0600);
            // Windows readers can temporarily prevent replacement of the daily file.
            $attempts = DIRECTORY_SEPARATOR === '\\' ? 11 : 1;
            for ($attempt = 1; $attempt <= $attempts; $attempt++) {
                if (@rename($temp, $path))
                    return TRUE;
                if ($attempt < $attempts)
                    usleep(20000);
            }
            return FALSE;
        } finally {
            if (is_file($temp))
                @unlink($temp);
        }
    }
}
