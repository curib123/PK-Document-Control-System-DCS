<?php
/**
 * Session files must still be destroyed when another request has the file open
 * (Windows refuses to delete open files). Uses CodeIgniter's real file driver.
 * Run: php tools/tests/session_destroy_in_use.php
 */
$system = realpath(__DIR__ . '/../../vendor/codeigniter/framework/system');
ob_start(); // as in a web request, no output precedes the session driver
define('BASEPATH', $system . DIRECTORY_SEPARATOR);
define('APPPATH', realpath(__DIR__ . '/../../application') . DIRECTORY_SEPARATOR);
$GLOBALS['session_test_log'] = [];
function log_message($level, $message) { $GLOBALS['session_test_log'][] = $level . ': ' . $message; }
function is_php($version) { return version_compare(PHP_VERSION, (string) $version, '>='); }
function config_item($item) { return NULL; }

require_once BASEPATH . 'libraries/Session/CI_Session_driver_interface.php';
require_once BASEPATH . 'libraries/Session/Session_driver.php';
require_once BASEPATH . 'libraries/Session/drivers/Session_files_driver.php';
require_once APPPATH . 'libraries/Session/drivers/MY_Session_files_driver.php';

/** Driver bound to a directory, as CodeIgniter builds it for the files driver. */
function make_session_driver(string $dir): MY_Session_files_driver
{
    $params = [
        'cookie_name' => 'pk_test_session', 'cookie_path' => '/', 'cookie_domain' => '',
        'cookie_secure' => FALSE, 'cookie_samesite' => 'Lax', 'match_ip' => FALSE,
        'save_path' => $dir, 'expiration' => 1800, '_sid_regexp' => '[0-9a-f]{32}'
    ];
    $driver = new MY_Session_files_driver($params);
    $driver->open($dir, 'pk_test_session');
    return $driver;
}

// Child mode: a background request for the same session. It opens the file and
// waits for the lock the main request holds, then reads and saves the session.
if (($argv[1] ?? '') === 'child') {
    $child = make_session_driver($argv[2]);
    $warnings = [];
    set_error_handler(static function ($no, $message) use (&$warnings) { $warnings[] = $message; return TRUE; });
    $data = $child->read($argv[3]);
    $saved = $child->write($argv[3], $data);
    $child->close();
    ob_end_clean();
    echo 'read=' . $data . ';saved=' . (($saved === TRUE || $saved === 0) ? 'yes' : 'no') . ';warnings=' . count($warnings) . "\n";
    exit;
}

$failures = 0;
$report = '';
function check_session(bool $ok, string $label): void
{
    global $failures, $report;
    $report .= ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
    if (!$ok) $failures++;
}
/** CodeIgniter reports success as TRUE or 0 depending on the PHP version. */
function destroyed($result): bool
{
    return $result === TRUE || $result === 0;
}

$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pk-session-test-' . bin2hex(random_bytes(4));
mkdir($dir, 0700, TRUE);

/** A fresh driver bound to the temp directory, with one session already stored. */
function driver_with_session(string $dir, string $id, string $data = 'user_id|i:7;'): MY_Session_files_driver
{
    $driver = make_session_driver($dir);
    $driver->read($id);
    $driver->write($id, $data);
    return $driver;
}
$file = static fn(string $id): string => $dir . DIRECTORY_SEPARATOR . 'pk_test_session' . $id;

try {
    check_session(get_parent_class('MY_Session_files_driver') === 'CI_Session_files_driver', 'custom driver extends the stock files driver');

    // 1. Ordinary destroy deletes the file.
    $id = bin2hex(random_bytes(16));
    $driver = driver_with_session($dir, $id);
    check_session(is_file($file($id)), 'session file exists before destroy');
    check_session(destroyed($driver->destroy($id)) && !file_exists($file($id)), 'unused session file is deleted');

    // 2. Destroying an already-missing session is not an error.
    check_session(destroyed($driver->destroy($id)), 'destroying a missing session succeeds');

    // 3. Another request has the file open (no lock): destroy still invalidates it.
    $id = bin2hex(random_bytes(16));
    $driver = driver_with_session($dir, $id);
    $waiter = fopen($file($id), 'c+b');
    $result = $driver->destroy($id);
    $gone = !file_exists($file($id));
    $empty = $gone || filesize($file($id)) === 0;
    fclose($waiter);
    check_session(destroyed($result), 'destroy succeeds while another handle holds the file open');
    check_session($empty, 'the session no longer carries any user data (' . ($gone ? 'deleted' : 'emptied') . ')');

    // 4. Another process holds the lock briefly (a request still running): destroy waits it out.
    $id = bin2hex(random_bytes(16));
    $driver = driver_with_session($dir, $id);
    // Like a concurrent request: open the file, then wait for the lock the destroyer holds.
    $script = '$h=fopen($argv[1],"c+b");echo "opened\n";flush();flock($h,LOCK_EX);usleep(150000);';
    $process = proc_open([PHP_BINARY, '-r', $script, $file($id)], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    fgets($pipes[1]); // the other request now has the file open and is waiting on its lock
    $started = microtime(TRUE);
    $result = $driver->destroy($id);
    $waited = microtime(TRUE) - $started;
    proc_close($process);
    check_session(destroyed($result), 'destroy succeeds once a briefly-running request lets go');
    check_session(!file_exists($file($id)) || filesize($file($id)) === 0, 'that session carries no data afterwards');
    $report .= sprintf("INFO destroy waited %.0f ms for the other request\n", $waited * 1000);

    // 5. Periodic rotation: the old file is kept (not destroyed) so a background
    //    request waiting on it still reads and saves its session without warnings.
    //    Destroying the file under it is what produced "touch(): Unable to create
    //    file ... Permission denied" and failed session_write_close() in the logs.
    $config = [];
    if (!function_exists('pk_base_url')) { function pk_base_url() { return 'http://localhost/'; } }
    define('PK_ROOT', dirname(APPPATH));
    require APPPATH . 'config/config.php';
    check_session(($config['sess_regenerate_destroy'] ?? NULL) === FALSE, 'periodic rotation is configured not to destroy the old session file');

    $id = bin2hex(random_bytes(16));
    $driver = driver_with_session($dir, $id);
    $process = proc_open([PHP_BINARY, __FILE__, 'child', $dir, $id], [1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
    usleep(700000);       // the background request has opened the file and is waiting on the lock
    $driver->close();     // what PHP does when rotating without destroying the old session
    $output = trim(stream_get_contents($pipes[1]));
    proc_close($process);
    check_session($output === 'read=user_id|i:7;;saved=yes;warnings=0',
        'a request waiting during rotation reads and saves its session cleanly (' . $output . ')');

    // 6. Nothing in these scenarios needed an error-level log entry.
    $errors = array_filter($GLOBALS['session_test_log'], static fn($m) => strpos($m, 'error:') === 0);
    check_session($errors === [], 'no error-level session log entries');
} finally {
    foreach (glob($dir . DIRECTORY_SEPARATOR . '*') ?: [] as $f) @unlink($f);
    @rmdir($dir);
}

ob_end_clean();
echo $report;
echo $failures === 0 ? "Session destroy tests passed.\n" : "$failures session check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
