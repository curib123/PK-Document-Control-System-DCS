<?php
// Interactive, server-local reset. No HTTP endpoint or unattended confirmation flag.
if (PHP_SAPI !== 'cli') exit(1);
define('PK_ROOT', dirname(__DIR__));
define('BASEPATH', PK_ROOT . '/');
require PK_ROOT . '/application/services/backup/backup_service.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function ensureReset(bool $ok, string $message): void
{
    if (!$ok) throw new RuntimeException($message);
}

function adminRecord(mysqli $conn): array
{
    $row = $conn->query("SELECT u.id,u.password_hash FROM users u JOIN roles r ON u.role_id=r.id
        WHERE BINARY u.username='admin' AND u.active=1 AND r.active=1 AND r.name='Administrator'")->fetch_assoc();
    ensureReset($row && password_get_info($row['password_hash'])['algoName'] !== 'unknown',
        'An active admin account with an initialized password is required.');
    return $row;
}

function resetRecords(mysqli $conn, string $seed, array $tables): void
{
    $admin = adminRecord($conn);
    $id = (int)$admin['id'];
    $defaults = ['roles','permissions','role_permissions','settings','workflows','workflow_versions'];
    $conn->query('SET FOREIGN_KEY_CHECKS=0');
    foreach (array_diff($tables, ['users','schema_migrations']) as $table) {
        $conn->query("DELETE FROM `$table`");
    }
    $conn->query("DELETE FROM users WHERE id<>$id");
    $conn->query("UPDATE users SET leader_id=NULL,role_id=1,session_version=session_version+1 WHERE id=$id");
    foreach ($defaults as $table) {
        $columns = array_column($conn->query("SHOW COLUMNS FROM $seed.$table")->fetch_all(), 0);
        $fields = '`' . implode('`,`', $columns) . '`';
        $conn->query("INSERT INTO $table ($fields) SELECT $fields FROM $seed.$table");
    }
    $conn->query("UPDATE workflows SET created_by=$id");
    $conn->query("UPDATE workflow_versions SET created_by=$id");
    $conn->query("INSERT INTO user_roles (user_id,role_id) VALUES ($id,1)");
    $conn->query('SET FOREIGN_KEY_CHECKS=1');

    ensureReset(adminRecord($conn) === $admin, 'Admin verification failed.');
    foreach (array_diff($tables, ['schema_migrations']) as $table) {
        $expected = in_array($table, ['users','user_roles'], true) ? 1 : 0;
        if (in_array($table, $defaults, true)) {
            $expected = (int)$conn->query("SELECT COUNT(*) FROM $seed.$table")->fetch_row()[0];
            ensureReset($expected > 0, "Missing defaults for $table.");
        }
        ensureReset((int)$conn->query("SELECT COUNT(*) FROM `$table`")->fetch_row()[0] === $expected,
            "Row count mismatch in $table.");
    }
    $keys = $conn->query("SELECT TABLE_NAME,COLUMN_NAME,REFERENCED_TABLE_NAME,REFERENCED_COLUMN_NAME
        FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND REFERENCED_TABLE_NAME IS NOT NULL");
    foreach ($keys->fetch_all() as [$table,$column,$parent,$key]) {
        $missing = $conn->query("SELECT 1 FROM `$table` t LEFT JOIN `$parent` p ON t.`$column`=p.`$key`
            WHERE t.`$column` IS NOT NULL AND p.`$key` IS NULL LIMIT 1");
        ensureReset(!$missing->num_rows, "Broken reference in $table.$column.");
    }
}

function resetStorageAndDatabase(mysqli $conn, string $seed, array $tables): void
{
    $storage = PK_ROOT . '/storage';
    $stage = $storage . '/.reset-' . bin2hex(random_bytes(8));
    ensureReset(mkdir($stage, 0700), 'Cannot stage storage.');
    $moved = [];
    $conn->begin_transaction();
    try {
        resetRecords($conn, $seed, $tables);
        foreach (['documents','audit','previews','sessions'] as $name) {
            $path = "$storage/$name";
            if (!is_dir($path)) continue;
            ensureReset(!is_link($path) && realpath($path) === realpath($storage) . DIRECTORY_SEPARATOR . $name,
                "Unexpected storage path for $name.");
            foreach (new FilesystemIterator($path) as $file) {
                ensureReset($file->isFile() && !$file->isLink(), "Unexpected entry in $name.");
            }
            ensureReset(rename($path, "$stage/$name"), "Cannot stage $name.");
            $moved[] = $name;
            ensureReset(mkdir($path, 0700), "Cannot recreate $name.");
        }
        $conn->commit();
    } catch (Throwable $error) {
        $conn->rollback();
        foreach (array_reverse($moved) as $name) {
            $path = "$storage/$name";
            if (is_dir($path)) rmdir($path);
            if (!rename("$stage/$name", $path)) echo "Recover $name from $stage before use.\n";
        }
        rmdir($stage);
        throw $error;
    }
    foreach ($moved as $name) {
        foreach (new FilesystemIterator("$stage/$name") as $file) unlink($file->getPathname());
        rmdir("$stage/$name");
    }
    if (!rmdir($stage)) echo "Reset committed. Check leftover private files at $stage.\n";
}

function runReset(array $config): void
{
    $name = $config['database'];
    ensureReset(getenv('PK_TEST_DB') !== '1' || !is_file(PK_ROOT . '/public/index.php'),
        'Test resets require an isolated storage fixture.');
    ensureReset(in_array($config['hostname'], ['127.0.0.1','localhost'], true)
        && ($name === 'pk_dts' || (getenv('PK_TEST_DB') === '1' && str_ends_with($name, '_test'))),
        'Only the local PK DCS database is supported.');
    $conn = new mysqli($config['hostname'], $config['username'], $config['password'], $name, $config['port']);
    $conn->set_charset('utf8mb4');
    adminRecord($conn);
    $backup = new Backup_service(PK_ROOT);
    echo "\nPK Document Control System | Reset\n\nInstallation: " . PK_ROOT . "\n";
    echo "Database: 127.0.0.1:{$config['port']}/$name\nRecovery folder: " . $backup->directory() . "\n\n";
    echo "Keep only admin and its password. Restore default roles, permissions, workflows and settings.\n";
    echo "Remove all other users, documents, master data, requests, history and sessions.\n";
    echo "Close active work. Keep this window open until completion.\n\nType RESET $name to proceed or press Enter to cancel: ";
    if (trim((string)fgets(STDIN)) !== "RESET $name") {
        echo "Cancelled. No reset performed.\n";
        return;
    }
    $guard = fopen(PK_ROOT . '/storage/.reset.lock', 'c+');
    ensureReset($guard && flock($guard, LOCK_EX | LOCK_NB), 'System busy. Close active requests and retry.');
    $seed = 'pk_reset_' . bin2hex(random_bytes(8)) . '_test';
    $conn->query("CREATE DATABASE $seed CHARACTER SET utf8mb4");
    try {
        $conn->select_db($seed);
        $conn->multi_query(file_get_contents(PK_ROOT . '/database/pk_dts.sql'));
        do {
            if ($result = $conn->store_result()) $result->free();
        } while ($conn->more_results() && $conn->next_result());
        $known = array_column($conn->query('SHOW TABLES')->fetch_all(), 0);
        $conn->select_db($name);
        $tables = array_column($conn->query('SHOW TABLES')->fetch_all(), 0);
        ensureReset(!array_diff($known, $tables) && !array_diff($tables, $known, ['revision_template_releases']),
            'Unexpected database schema. Reset stopped.');
        ensureReset(!$conn->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE()
            AND (ENGINE IS NULL OR ENGINE <> 'InnoDB')")->num_rows, 'Transactional tables required.');
        echo "\nCreating and verifying encrypted recovery backup...\n";
        $backup->with_reset_snapshot(function ($archive) use ($conn, $seed, $tables) {
            echo "Verified recovery archive: $archive\nResetting data...\n";
            resetStorageAndDatabase($conn, $seed, $tables);
            echo "Reset complete. Sign in as admin with your existing password.\n";
        });
    } finally {
        $conn->query("DROP DATABASE $seed");
    }
}

try {
    if (getenv('PK_TEST_DB') !== '1' && is_file(PK_ROOT . '/.env.backup.php')) {
        require PK_ROOT . '/.env.backup.php';
    }
    require PK_ROOT . '/application/config/database.php';
    runReset($db['default']);
} catch (Throwable $error) {
    fwrite(STDERR, "Reset error: " . $error->getMessage() . "\n");
    exit(1);
}
