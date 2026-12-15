<?php
require_once APPPATH . 'services/audit/audit_describer.php';
require_once APPPATH . 'services/audit/audit_changes.php';
$dt_path = 'admin/audit';
$dt_columns = ['timestamp' => 'Recorded At', 'actor' => 'User', 'ip_address' => 'IP Address', 'summary' => 'What Happened', 'status' => 'Result'];
$dt_rows = [];
foreach ($rows as $row) {
    $summary = Audit_describer::describe($row, '');
    $address = $row['ip_address'] ?? 'Not recorded';
    $sections = [[
        'key' => 'overview',
        'fields' => [
            'What happened' => $summary,
            'User' => $row['actor_name'],
            'Recorded At' => $row['timestamp'],
            'IP Address' => $address
        ]
    ]];
    $changes = Audit_changes::section($row['metadata']);
    if ($changes) $sections[] = $changes;
    $technical = [
        'User ID' => $row['actor_id'],
        'System action' => $row['action']
    ];
    if ($row['subject'] !== '') $technical['Record'] = $row['subject'];
    // The snapshots are already compared in Changes. Keep event-specific context separately.
    $extra = array_diff_key($row['metadata'], array_flip([
        'before', 'after', 'result_type', 'truncated', 'snapshot_unavailable'
    ]));
    if (empty($extra['input'])) unset($extra['input']);
    if ($extra) $technical['Details'] = $extra;
    $sections[] = ['key'=>'technical', 'title'=>'Technical Details', 'fields'=>$technical];
    $dt_rows[] = [
        'id' => $row['id'],
        'cells' => [
            'timestamp' => $row['timestamp'],
            'actor' => $row['actor_name'],
            'ip_address' => $address,
            'summary' => $summary,
            'status' => $row['status']
        ],
        'display' => [
            'kind' => 'record',
            'header' => ['title' => 'Activity Record', 'status' => $row['status']],
            'sections' => $sections
        ],
        'buttons' => [['type' => 'view']]
    ];
}
$dt_q = $table['q'];
$dt_filter = $table['status'];
$dt_filter_values = ['status' => $table['status'], 'from' => $table['from'], 'to' => $table['to']];
$dt_filters = ['status' => ['' => 'All Results', 'success' => 'Success', 'failed' => 'Failed']];
$dt_page = $table['page'];
$dt_limit = $table['limit'];
$dt_total = $total;
$dt_sort = 'timestamp';
$dt_dir = strtolower($table['dir']);
$dt_sortable = ['timestamp'];
$dt_date_filters = TRUE;
$dt_badges = ['status'];
$dt_create = '';
?>
<?php if ($audit_warnings): ?>
<section class="workspace-card mb-3">
    <?php foreach ($audit_warnings as $warning): ?>
        <p class="small text-danger px-3 mb-2" role="status"><?= html_escape($warning) ?></p>
    <?php endforeach; ?>
</section>
<?php endif; ?>
<?php $this->load->view('reusable_components/reusable_datatable', compact(
    'dt_path',
    'dt_columns',
    'dt_rows',
    'dt_q',
    'dt_filter',
    'dt_filter_values',
    'dt_filters',
    'dt_page',
    'dt_limit',
    'dt_total',
    'dt_sort',
    'dt_dir',
    'dt_sortable',
    'dt_date_filters',
    'dt_badges',
    'dt_create'
)); ?>
