<?php
/**
 * Rebuild database/pk_dts.sql so it contains every migration in database/migrations.
 *
 *   php tools/build_baseline.php
 *
 * Imports the current baseline into a throwaway database, applies each migration
 * the way the MySQL client would (a failing "already applied" script just stops),
 * dumps the result back over database/pk_dts.sql and drops the throwaway database.
 * Run it after adding a migration, then run `php tools/tests/schema_baseline.php`.
 *
 * Connection: DB_HOST, DB_PORT, DB_USERNAME, DB_PASSWORD. The mysqldump binary comes
 * from PK_MYSQLDUMP, else XAMPP on Windows, else PATH. Never touches the live database.
 */
if (PHP_SAPI !== 'cli') exit("CLI only\n");
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__);
$baselinePath = $root . '/database/pk_dts.sql';
$host = getenv('DB_HOST') ?: '127.0.0.1';
$port = (int) (getenv('DB_PORT') ?: 3306);
$user = getenv('DB_USERNAME') ?: 'root';
$password = getenv('DB_PASSWORD') ?: '';

function run_script(mysqli $db, string $sql): void
{
    try {
        $db->multi_query($sql);
        do {
            if ($result = $db->store_result()) $result->free();
        } while ($db->more_results() && $db->next_result());
    } catch (mysqli_sql_exception $error) {
        // A migration that is already part of the baseline fails on its first statement.
    }
}

function dump_binary(): string
{
    $configured = trim((string) getenv('PK_MYSQLDUMP'));
    if ($configured !== '') return $configured;
    if (DIRECTORY_SEPARATOR === '\\')
        return rtrim((string) (getenv('XAMPP_HOME') ?: 'C:/xampp'), '\\/') . '/mysql/bin/mysqldump.exe';
    return 'mysqldump';
}

$migrations = glob($root . '/database/migrations/*.sql');
sort($migrations, SORT_STRING);
if (!$migrations) exit("No migrations found.\n");
$latest = basename(end($migrations));

$server = new mysqli($host, $user, $password, '', $port);
$name = 'pk_baseline_build_' . bin2hex(random_bytes(4)) . '_test';
$server->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
try {
    $db = new mysqli($host, $user, $password, $name, $port);
    $db->set_charset('utf8mb4');
    run_script($db, (string) file_get_contents($baselinePath));
    foreach ($migrations as $file)
        run_script($db, (string) file_get_contents($file));

    $output = tempnam(sys_get_temp_dir(), 'pk-baseline-');
    $process = proc_open([
        dump_binary(), '-h', $host, '-P', (string) $port, '-u', $user,
        '--default-character-set=utf8mb4', '--single-transaction', '--skip-comments',
        '--skip-add-drop-table', '--skip-add-locks', '--skip-lock-tables', '--complete-insert',
        '--hex-blob', '--routines=false', '--triggers=false', $name
    ], [1 => ['file', $output, 'w'], 2 => ['pipe', 'w']], $pipes, NULL,
        array_merge(getenv(), ['MYSQL_PWD' => $password]), ['bypass_shell' => TRUE]);
    if (!is_resource($process)) throw new RuntimeException('mysqldump could not be started.');
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);
    if (proc_close($process) !== 0) throw new RuntimeException('mysqldump failed: ' . trim($stderr));
    $body = str_replace("\r\n", "\n", (string) file_get_contents($output));
    @unlink($output);
    if (strpos($body, 'CREATE TABLE') === FALSE) throw new RuntimeException('The dump is empty.');
    // Replaying migrations consumes IDs on skipped INSERT IGNORE rows, so the counters differ
    // from run to run. A fresh database continues after the highest imported ID anyway.
    $body = preg_replace('/^(\) ENGINE=\w+) AUTO_INCREMENT=\d+/m', '$1', $body);

    $header = <<<TXT
-- PK DCS database baseline: schema plus seed data.
--
-- Complete as of every migration in database/migrations, through $latest.
-- Import into an EMPTY utf8mb4 database (MariaDB 10.4+ or MySQL); there are no
-- DROP statements, so importing into a populated database fails instead of
-- overwriting it. Do NOT run the migrations after importing this file: they are
-- only for databases created from an older baseline.
--
-- Seed data: roles, permissions and their grants, workflows, settings, default
-- categories, sample accounts and sample records. Create your own administrator
-- with tools/create_admin.php and review or remove the sample accounts before
-- any real use.
--
-- Regenerate when a migration is added: see "Rebuild the baseline" in readme.md.
-- tools/tests/schema_baseline.php fails when this file is behind the migrations.

TXT;
    file_put_contents($baselinePath, $header . $body);
    echo "Baseline rebuilt through $latest (" . substr_count($body, "\nCREATE TABLE") + (strpos($body, 'CREATE TABLE') === 0 ? 1 : 0) . " tables).\n";
} finally {
    $server->query("DROP DATABASE IF EXISTS `$name`");
}
