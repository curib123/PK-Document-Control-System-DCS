<?php
if (PHP_SAPI !== 'cli') exit(1);
define('BASEPATH', __DIR__);
require dirname(__DIR__, 2) . '/application/services/administration/organization_tree.php';

$members = [
    1=>['manager_id'=>NULL,'sort_order'=>1],
    2=>['manager_id'=>1,'sort_order'=>1],
    3=>['manager_id'=>1,'sort_order'=>2],
    4=>['manager_id'=>2,'sort_order'=>1],
    5=>['manager_id'=>4,'sort_order'=>1],
    6=>['manager_id'=>2,'sort_order'=>2],
    7=>['manager_id'=>NULL,'sort_order'=>2],
];
function expect_tree(bool $ok, string $case): void
{
    if (!$ok) throw new RuntimeException($case);
    echo "PASS $case\n";
}
foreach ([[1,1,NULL],[1,5,NULL],[2,4,NULL],[1,100,NULL],[7,NULL,2],[2,1,2],[9,NULL,NULL]] as $args) {
    $failed = FALSE;
    try { Organization_tree::changes($members, ...array_merge($args, [FALSE])); }
    catch (DomainException $error) { $failed = TRUE; }
    expect_tree($failed, 'reject invalid move ' . json_encode($args));
}
$move = array_column(Organization_tree::changes($members, 2, 7, NULL, FALSE), NULL, 'id');
expect_tree(count($move) === 2 && $move[2]['manager_id'] === 7 && $move[3]['sort_order'] === 1,
    'moving a branch preserves descendants and closes the old gap');
$order = array_column(Organization_tree::changes($members, 3, 1, 2, FALSE), 'sort_order', 'id');
expect_tree($order === [3=>1,2=>2], 'reorder siblings before a chosen peer');
$remove = array_column(Organization_tree::changes($members, 2, NULL, NULL, TRUE), NULL, 'id');
expect_tree(array_column($remove, 'manager_id', 'id') === [4=>1,6=>1,3=>1] &&
    array_column($remove, 'sort_order') === [1,2,3], 'promote reports in order without changing deeper levels');
$roots = array_column(Organization_tree::changes($members, 1, NULL, NULL, TRUE), 'manager_id', 'id');
expect_tree($roots === [2=>NULL,3=>NULL,7=>NULL], 'removing a root preserves other top-level members');
