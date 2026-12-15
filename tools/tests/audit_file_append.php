<?php
/**
 * Audit_file appends in place, keeps the on-disk format byte-for-byte, and
 * recovers from damaged day files instead of failing for the rest of the day.
 * Run: php tools/tests/audit_file_append.php
 */
define('BASEPATH', __DIR__ . '/');
$root = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pk-audit-test-' . bin2hex(random_bytes(4));
define('PK_ROOT', str_replace('\\', '/', $root));
mkdir($root . '/storage/audit', 0700, TRUE);
require_once __DIR__ . '/../../application/libraries/Audit_file.php';
require_once __DIR__ . '/../../application/services/audit/audit_service.php';
require_once __DIR__ . '/../../application/services/audit/audit_changes.php';
date_default_timezone_set('Asia/Manila');

$failures = 0;
function check_audit(bool $ok, string $label): void
{
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
    if (!$ok) $failures++;
}
function rrmdir_audit(string $dir): void
{
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') continue;
        $p = $dir . '/' . $item;
        is_dir($p) ? rrmdir_audit($p) : @unlink($p);
    }
    @rmdir($dir);
}

$dir = PK_ROOT . '/storage/audit';
$path = $dir . '/' . date('Y-m-d') . '.json';
$pretty = static fn(array $e): string => json_encode($e, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE) . "\n";
$audit = new Audit_file();

try {
    $diff = Audit_changes::section([
        'before' => [
            'users:1' => ['username'=>'old', 'active'=>1, 'first_name'=>'Ana', 'version'=>2, 'password_hash'=>'secret'],
            'user_roles:1:4' => ['role_id'=>4],
            'requests:3' => ['status'=>'draft']
        ],
        'after' => [
            'users:1' => ['username'=>'new', 'active'=>0, 'first_name'=>'Ana', 'version'=>3],
            'user_roles:1:9' => ['role_id'=>9],
            'requests:3' => ['status'=>'draft']
        ]
    ]);
    check_audit(array_column($diff['records'], 'operation') === ['Updated','Removed','Added'],
        'changes separate additions, removals and edits by record');
    check_audit($diff['records'][0]['fields'] === [
        ['label'=>'Username','old'=>'old','new'=>'new'],
        ['label'=>'Active','old'=>'Active','new'=>'Inactive']
    ], 'only changed approved fields are shown, including a change to zero');
    check_audit(Audit_changes::section([]) === NULL && !Audit_changes::section([
        'before'=>['users:1'=>['active'=>1]], 'after'=>[], 'truncated'=>TRUE
    ])['records'], 'missing and partial snapshots cannot invent a deletion');

    // 1. First write creates a valid array.
    $_SERVER['REMOTE_ADDR'] = '192.0.2.10';
    $_SERVER['HTTP_X_FORWARDED_FOR'] = '192.0.2.91';
    check_audit($audit->append(1, 'auth/login', 'users:1') === TRUE, 'first append succeeds');
    $one = json_decode(file_get_contents($path), TRUE);
    check_audit(is_array($one) && count($one) === 1 && $one[0]['action'] === 'auth/login', 'new file is a valid one-entry array');

    check_audit($one[0]['ip_address'] === '192.0.2.10', 'uses the client address, ignoring untrusted forwarded values');
    $_SERVER['REMOTE_ADDR'] = '2001:db8::42';
    // 2. Several appends stay valid, ordered, and byte-identical to a full pretty-print.
    $audit->append(2, 'documents/save', 'softcopy:9', ['title' => "Ünï / \"quoted\"\nline", 'nested' => ['a' => [1, 2]]], 'success');
    $audit->append(3, 'files/download', NULL, [], 'bogus-status');
    $all = json_decode(file_get_contents($path), TRUE);
    check_audit(count($all) === 3 && array_column($all, 'actor_id') === [1, 2, 3], 'three appends stay in order');
    check_audit(file_get_contents($path) === $pretty($all), 'file is byte-identical to a full pretty-printed array');
    check_audit($all[2]['status'] === 'failed', 'unknown status is stored as failed');
    check_audit($all[1]['metadata']['title'] === "Ünï / \"quoted\"\nline", 'special characters round-trip');

    // 3. The viewer reads the appended file without warnings.
    $listing = (new Audit_service($dir))->listing(['limit' => 10, 'page' => 1, 'dir' => 'DESC']);
    check_audit($listing['total'] === 3 && $listing['warnings'] === [], 'Audit_service lists appended entries cleanly');
    $byIp = (new Audit_service($dir))->listing(['q' => '2001:db8::42']);
    check_audit($byIp['total'] === 2 && $byIp['rows'][0]['ip_address'] === '2001:db8::42', 'IPv6 is displayed and searchable for successes and failures');
    $viewer = new Audit_service($dir);
    $ref = $listing['rows'][2]['reference'];
    check_audit($viewer->listing(['q'=>'Ana Cruz'], [1=>'Ana Cruz'])['total'] === 1 &&
        $viewer->listing(['q'=>'signed in'])['total'] === 1, 'search matches the displayed user and action');
    check_audit($viewer->listing(['actor'=>'2'])['total'] === 1 &&
        $viewer->listing(['record'=>'users:1'])['total'] === 1 &&
        $viewer->listing(['record'=>'users:10'])['total'] === 0, 'user and record history use exact identities');
    $failed = $viewer->listing(['status'=>'failed']);
    check_audit($failed['total'] === 1 && $failed['counts'] === ['success'=>2,'failed'=>1],
        'result counts track all matching activity before filtering on outcome');

    // 4. A file in the old writer's format (written whole) is extended in place.
    $legacy = $all;
    unset($legacy[0]['ip_address']);
    file_put_contents($path, $pretty($legacy));
    $old = (new Audit_service($dir))->listing(['q' => 'auth/login']);
    check_audit($old['total'] === 1 && $old['rows'][0]['ip_address'] === NULL, 'older activity has no invented IP address');
    $audit->append(4, 'view/dashboard');
    $after = json_decode(file_get_contents($path), TRUE);
    check_audit(count($after) === 4 && file_get_contents($path) === $pretty($after), 'previously written file is extended in place');
    check_audit($viewer->listing(['dir'=>'ASC', 'q'=>$ref])['rows'][0]['action'] === 'auth/login' &&
        $viewer->listing(['q'=>strtolower($ref)])['total'] === 1, 'references survive sorting and new entries');
    check_audit($viewer->listing(['type'=>'actions'])['total'] === 3 &&
        $viewer->listing(['type'=>'views'])['total'] === 1, 'page views can be isolated or excluded');
    check_audit($viewer->listing(['until'=>$listing['until']])['total'] === 3 &&
        $viewer->listing(['until'=>$listing['until'], 'dir'=>'ASC'])['total'] === 3 &&
        $viewer->listing([])['total'] === 4, 'new appends do not shift a paged activity list until refreshed');
    $audit->append(1, 'places/specific/save', NULL, [
        'before'=>['specifics:12'=>['name'=>'Desk east', 'password_hash'=>'hidden-token']],
        'after'=>['specifics:12'=>['name'=>'Desk west', 'password_hash'=>'hidden-token-changed']]
    ]);
    $changes = $viewer->listing(['type'=>'changes','record'=>'specifics:12']);
    check_audit($changes['total'] === 1 && $changes['rows'][0]['event']['count'] === 1 &&
        $viewer->listing(['q'=>'Desk east'])['total'] === 1 && $viewer->listing(['q'=>'desk west'])['total'] === 1 &&
        $viewer->listing(['q'=>'hidden-token'])['total'] === 0, 'search covers tracked old and new values only');

    // 5. A minified (valid but differently formatted) array is preserved and re-formatted.
    file_put_contents($path, json_encode($legacy));
    check_audit($audit->append(5, 'view/other') === TRUE, 'valid array in another layout accepts an append');
    $after = json_decode(file_get_contents($path), TRUE);
    check_audit(count($after) === 4 && $after[0]['actor_id'] === 1 && $after[3]['actor_id'] === 5, 'existing entries are kept when re-formatting');

    // 6. A damaged file is set aside intact and logging continues.
    $damaged = substr($pretty($legacy), 0, 120);
    file_put_contents($path, $damaged);
    check_audit($audit->append(6, 'view/after-damage') === TRUE, 'append succeeds after the day file is damaged');
    $fresh = json_decode(file_get_contents($path), TRUE);
    check_audit(is_array($fresh) && count($fresh) === 1 && $fresh[0]['actor_id'] === 6, 'a fresh valid file replaces the damaged one');
    $aside = glob($path . '.damaged-*') ?: [];
    check_audit(count($aside) === 1 && file_get_contents($aside[0]) === $damaged, 'the damaged bytes are preserved for inspection');
    check_audit((new Audit_service($dir))->listing(['limit' => 10, 'page' => 1])['total'] === 1, 'quarantined files do not break the viewer');

    // 7. A refused write leaves the existing file valid (closing bracket restored).
    $before = file_get_contents($path);
    $handle = fopen($path, 'rb');
    $method = new ReflectionMethod(Audit_file::class, 'write_at');
    $method->setAccessible(TRUE);
    set_error_handler(static fn() => TRUE); // PHP reports the refused write as a notice.
    $refused = $method->invoke($audit, $handle, strlen($before) - 3, ",\n    {}\n]\n", "\n]\n");
    restore_error_handler();
    fclose($handle);
    check_audit($refused === FALSE, 'a write on a read-only handle is reported as failed');
    check_audit(file_get_contents($path) === $before, 'file is unchanged after a failed write');

    // 8. Many appends stay valid; report the time for a large day.
    unlink($path);
    foreach (glob($path . '.damaged-*') ?: [] as $f) unlink($f);
    $started = microtime(TRUE);
    for ($i = 1; $i <= 2000; $i++)
        $audit->append(1, 'view/documents/softcopy', NULL, ['i' => $i]);
    $elapsed = microtime(TRUE) - $started;
    $big = json_decode(file_get_contents($path), TRUE);
    check_audit(is_array($big) && count($big) === 2000 && $big[1999]['metadata']['i'] === 2000, '2000 appends stay valid and ordered');
    printf("INFO 2000 appends took %.2fs (%.2f ms each)\n", $elapsed, $elapsed / 2000 * 1000);
} finally {
    rrmdir_audit($root);
}

echo $failures === 0 ? "Audit file append tests passed.\n" : "$failures audit file check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
