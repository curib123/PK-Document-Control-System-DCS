<?php
/**
 * database/pk_dts.sql must already contain every migration in database/migrations.
 *
 * Imports the baseline into a throwaway database, replays each migration the way
 * the MySQL client would (a script stops at its first error, so the "already
 * applied" ones fail harmlessly), and requires that nothing changed. A migration
 * that still changes the schema or data means the baseline is stale.
 *
 * Run: php tools/tests/schema_baseline.php
 */
if (PHP_SAPI !== 'cli') exit(1);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$root = dirname(__DIR__, 2);
$failures = 0;
function check_baseline(bool $ok, string $label): void
{
    global $failures;
    echo ($ok ? 'PASS ' : 'FAIL ') . $label . "\n";
    if (!$ok) $failures++;
}

/** Run a multi-statement script; a failing statement ends it, as in the mysql client. */
function run_script(mysqli $db, string $sql): ?string
{
    try {
        $db->multi_query($sql);
        do {
            if ($result = $db->store_result()) $result->free();
        } while ($db->more_results() && $db->next_result());
    } catch (mysqli_sql_exception $error) {
        return $error->getMessage();
    }
    return NULL;
}

/** Table definitions and content checksums: any schema or data change alters this. */
function fingerprint(mysqli $db, string $name): array
{
    $print = [];
    $tables = $db->query("SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='$name' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME");
    foreach ($tables as $row) {
        $table = $row['TABLE_NAME'];
        $ddl = $db->query("SHOW CREATE TABLE `$table`")->fetch_row()[1];
        $ddl = preg_replace('/ AUTO_INCREMENT=\d+/', '', $ddl);
        $checksum = $db->query("CHECKSUM TABLE `$table`")->fetch_row()[1];
        $print[$table] = md5($ddl) . ':' . $checksum;
    }
    return $print;
}

$server = new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USERNAME') ?: 'root', getenv('DB_PASSWORD') ?: '',
    '', (int) (getenv('DB_PORT') ?: 3306));
$name = 'pk_baseline_' . bin2hex(random_bytes(4)) . '_test';
$server->query("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci");
try {
    $db = new mysqli(getenv('DB_HOST') ?: '127.0.0.1', getenv('DB_USERNAME') ?: 'root', getenv('DB_PASSWORD') ?: '',
        $name, (int) (getenv('DB_PORT') ?: 3306));
    $db->set_charset('utf8mb4');

    $baseline = file_get_contents($root . '/database/pk_dts.sql');
    $error = run_script($db, $baseline);
    check_baseline($error === NULL, 'baseline imports into an empty database' . ($error ? ': ' . $error : ''));

    $migrations = glob($root . '/database/migrations/*.sql');
    sort($migrations, SORT_STRING);
    $latest = basename(end($migrations));
    check_baseline(strpos($baseline, 'through ' . $latest) !== FALSE,
        'baseline header names the newest migration (' . $latest . ')');

    $tables = array_column($db->query('SHOW TABLES')->fetch_all(MYSQLI_NUM), 0);
    check_baseline(count($tables) >= 40, 'baseline creates the full table set (' . count($tables) . ' tables)');
    foreach (['user_roles', 'scanned_documents', 'scanned_categories', 'scanned_category_allocations',
        'softcopy_signatory_references', 'task_notification_receipts', 'request_notification_receipts',
        'login_attempts', 'organization_members'] as $required) {
        check_baseline(in_array($required, $tables, TRUE), 'baseline includes table ' . $required);
    }
    $initial = $db->query("SELECT username,active,password_hash FROM users")->fetch_all();
    check_baseline($initial === [['admin', '0', '!setup-required']], 'only an uninitialized administrator is seeded');
    $defaults = $db->query("SELECT COUNT(DISTINCT w.id) FROM workflows w
        JOIN workflow_versions v ON v.workflow_id=w.id AND v.is_default=1 AND v.status='published'
        JOIN users u ON u.id=w.created_by AND u.id=v.created_by WHERE w.active=(w.workflow_key <> 'softcopy_cancel')")->fetch_row();
    check_baseline((int) $defaults[0] === 18, 'all default request workflows have a published route and owner');
    foreach (array_diff($tables, ['roles','permissions','role_permissions','users','user_roles',
        'settings','workflows','workflow_versions','schema_migrations']) as $table) {
        check_baseline((int) $db->query("SELECT COUNT(*) FROM $table")->fetch_row()[0] === 0,
            "no sample data in $table");
    }
    $admin = $db->query("SELECT COUNT(*) FROM roles WHERE name='Administrator' AND active=1")->fetch_row()[0];
    $permissions = $db->query('SELECT COUNT(*) FROM permissions')->fetch_row()[0];
    check_baseline((int) $admin === 1 && (int) $permissions > 100, 'baseline seeds the Administrator role and permission catalogue');
    foreach ([['files', 'download_locked'], ['documents', 'hard_delete'], ['softcopy', 'request_revision_template'],
        ['scanned_documents', 'dispose']] as [$module, $action]) {
        $found = $db->query("SELECT COUNT(*) FROM permissions WHERE module_key='$module' AND action_key='$action'")->fetch_row()[0];
        check_baseline((int) $found === 1, "baseline seeds permission $module.$action");
    }

    $activity = $db->query("SELECT module_label FROM permissions WHERE module_key='audit' AND action_key='view'")->fetch_row();
    check_baseline(($activity[0] ?? '') === 'Activity Logs', 'existing audit permission labels Activity Logs');
    $sections = $db->query("SELECT COUNT(*) FROM settings WHERE setting_key IN
        ('system_information.contact','system_information.about','system_information.user-guide','system_information.dfd')")->fetch_row();
    check_baseline((int) $sections[0] === 4, 'system information sections have separate versioned settings');
    $db->query("INSERT INTO organization_members (name,job_title,department,sort_order)
        VALUES ('Sample lead','Director','Office',1)");
    $lead = $db->insert_id;
    $db->query("INSERT INTO organization_members (name,job_title,department,sort_order,manager_id)
        VALUES ('Sample staff','Clerk','Office',1,$lead)");
    check_baseline(run_script($db, "DELETE FROM organization_members WHERE id=$lead") !== NULL,
        'a manager cannot be deleted while reports still reference them');
    check_baseline(run_script($db, "UPDATE organization_members SET manager_id=999999 WHERE id=$lead") !== NULL,
        'reporting relationships require an existing manager');
    $db->query("UPDATE settings SET value=JSON_OBJECT('phone','555-0101'), version=2 WHERE setting_key='system_information.contact'");
    $before = fingerprint($db, $name);
    $changed = [];
    foreach ($migrations as $file) {
        run_script($db, file_get_contents($file)); // "already applied" errors are expected and ignored
        $after = fingerprint($db, $name);
        $delta = array_keys(array_diff_assoc($after, $before)) ?: [];
        $delta = array_merge($delta, array_diff(array_keys($after), array_keys($before)));
        if ($delta) $changed[basename($file)] = array_unique($delta);
        $before = $after;
    }
    if ($changed) {
        foreach ($changed as $file => $tablesChanged)
            echo "  $file changed: " . implode(', ', $tablesChanged) . "\n";
    }
    check_baseline($changed === [], 'replaying every migration on the baseline changes nothing (baseline is current)');
} finally {
    $server->query("DROP DATABASE IF EXISTS `$name`");
}

echo $failures === 0 ? "Schema baseline tests passed.\n" : "$failures baseline check(s) failed.\n";
exit($failures === 0 ? 0 : 1);
