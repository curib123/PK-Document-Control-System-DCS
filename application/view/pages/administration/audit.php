<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$base = site_url('admin/audit');
$dt_filter_values = array_intersect_key($table, array_flip(['q','type','status','period','from','to','actor','record','limit','dir']));
$dt_filter_values['dir'] = strtolower($table['dir']);
$dt_layout = 'table';
$dt_folder_show_documents = TRUE;
$dt_limit = $table['limit'];
$dt_total = $total;
$dt_page = $table['page'];
$dt_pages = max(1, (int) ceil($total / $dt_limit));
$url = static function (array $overrides = []) use ($base, $dt_filter_values) {
    $params = $overrides + $dt_filter_values;
    if ($params['period'] !== 'custom') unset($params['from'], $params['to']);
    return $base . '?' . http_build_query(array_filter($params, static fn($v) => $v !== ''));
};
$dt_link = static fn($page) => $url(['page'=>$page, 'until'=>$until]);
$filtered = $table['period'] !== 'all' || $table['q'] !== '' || $table['status'] !== '' ||
    $table['type'] !== '' || $table['actor'] !== '' || $table['record'] !== '';
$icons = [
    'views'=>'fa-eye', 'auth'=>'fa-right-to-bracket', 'requests'=>'fa-clipboard-check',
    'documents'=>'fa-file-lines', 'files'=>'fa-folder-open', 'places'=>'fa-location-dot',
    'admin'=>'fa-gear', 'system'=>'fa-circle-info', 'other'=>'fa-clock-rotate-left'
];
$descending = $table['dir'] === 'DESC';
?>
<section class="workspace-card activity-log" data-live-table aria-labelledby="activity-title">
    <header class="activity-heading">
        <h1 id="activity-title"><i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i> Activity Logs</h1>
        <div>
            <a data-table-clear href="<?= $base ?>" <?= $filtered ? '' : 'hidden' ?>>Clear filters</a>
            <button class="btn btn-light btn-sm" type="submit" form="tableFilter">
                <i class="fa-solid fa-rotate" aria-hidden="true"></i> Refresh
            </button>
        </div>
    </header>
    <div class="activity-filters">
        <form id="tableFilter" method="get" action="<?= $base ?>" autocomplete="off">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input class="form-control" type="search" name="q" maxlength="100" aria-label="Search activity"
                placeholder="Search user, IP, record or value" value="<?= html_escape($table['q']) ?>">
            <input type="hidden" name="page" value="1">
            <?php foreach (['status','dir','actor','record'] as $key): ?>
                <input type="hidden" name="<?= $key ?>" value="<?= html_escape($dt_filter_values[$key]) ?>">
            <?php endforeach; ?>
        </form>
        <select class="form-select" form="tableFilter" aria-label="Activity type" name="type" data-auto-submit autocomplete="off">
            <?php foreach (Audit_describer::TYPES as $key=>$label): ?>
                <option value="<?= $key ?>" <?= $key === $table['type'] ? 'selected' : '' ?>><?= html_escape($label) ?></option>
            <?php endforeach; ?>
        </select>
        <?php require APPPATH . 'view/reusable_components/table_dates.php'; ?>
    </div>
    <div class="table-update-status" data-table-status role="status" aria-live="polite" hidden></div>
    <div data-table-results>
        <?php foreach ($audit_warnings as $warning): ?>
            <p class="activity-warning" role="status"><?= html_escape($warning) ?></p>
        <?php endforeach; ?>
        <?php if ($table['actor'] !== '' || $table['record'] !== ''): ?>
            <div class="activity-scope">
                <?php foreach (['actor'=>$actor_filter, 'record'=>Audit_changes::record_label($table['record'])] as $key=>$value):
                    if ($table[$key] === '') continue; ?>
                    <a href="<?= html_escape($url([$key=>''])) ?>" aria-label="Remove filter for <?= html_escape($value) ?>">
                        <i class="fa-solid <?= $key === 'actor' ? 'fa-user' : 'fa-hashtag' ?>" aria-hidden="true"></i>
                        <?= html_escape($value) ?> <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <div class="activity-options">
            <nav aria-label="Filter activity by result">
                <?php foreach ([''=>'All results','success'=>'Success','failed'=>'Failed'] as $value=>$label): ?>
                    <a href="<?= html_escape($url(['status'=>$value])) ?>" data-result="<?= $value ?>"
                        <?= $table['status'] === $value ? 'aria-current="true"' : '' ?>>
                        <?= $label ?> <span><?= number_format($counts[$value] ?? array_sum($counts)) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
            <a class="activity-sort" href="<?= html_escape($url(['dir'=>$descending ? 'asc' : 'desc', 'until'=>$until])) ?>"
                aria-label="Show <?= $descending ? 'oldest' : 'newest' ?> activity first">
                <i class="fa-solid <?= $descending ? 'fa-arrow-down-wide-short' : 'fa-arrow-up-wide-short' ?>" aria-hidden="true"></i>
                <span><?= $descending ? 'Newest first' : 'Oldest first' ?></span>
            </a>
        </div>
        <?php if (!$rows): ?>
            <div class="empty-state" role="status">
                <i class="fa-solid fa-clock-rotate-left" aria-hidden="true"></i>
                <strong><?= $filtered ? 'No matching activity' : 'No activity to show' ?></strong>
                <?php if ($filtered): ?><a href="<?= $base ?>">Clear filters to see all activity</a><?php endif; ?>
            </div>
        <?php else: ?>
        <table class="activity-table" aria-label="Activity Logs">
            <thead><tr>
                <th scope="col">Activity</th>
                <th scope="col">User / IP address</th>
                <th scope="col" aria-sort="<?= $descending ? 'descending' : 'ascending' ?>">Recorded (PHT)</th>
                <th scope="col">Result</th>
                <th scope="col"><span class="visually-hidden">View</span></th>
            </tr></thead>
            <tbody>
            <?php foreach ($rows as $row):
                $event = $row['event'];
                $address = $row['ip_address'] ?? 'Not recorded';
                $stamp = (new DateTimeImmutable($row['timestamp']))->setTimezone(new DateTimeZone('Asia/Manila'));
                $technical = ['System action'=>$row['action'], 'User ID'=>$row['actor_id']];
                if ($row['subject'] !== '') $technical['Record'] = $row['subject'];
                $extra = array_diff_key($row['metadata'], array_flip([
                    'before','after','result_type','truncated','snapshot_unavailable','reason'
                ]));
                if (empty($extra['input'])) unset($extra['input']);
                if ($extra) $technical['Details'] = $extra;
                $sections = [[
                    'key'=>'overview',
                    'fields'=>['User'=>$row['actor_name'], 'IP address'=>$address, 'Recorded'=>$stamp->format('M j, Y · g:i:s A') . ' PHT']
                ]];
                if ($event['changes']) $sections[] = $event['changes'];
                $sections[] = ['key'=>'technical','title'=>'Technical details','fields'=>$technical];
                $display = [
                    'kind'=>'record', 'domain'=>'activity',
                    'header'=>['title'=>$event['title'], 'eyebrow'=>'Activity Record · ' . $row['reference'], 'status'=>$row['status']],
                    'sections'=>$sections, 'activity'=>[
                        'reference'=>$row['reference'], 'name'=>$event['name'], 'label'=>$event['label'],
                        'reason'=>$event['reason'], 'count'=>$event['count'],
                        'actorUrl'=>$base . '?actor=' . $row['actor_id'],
                        'recordUrl'=>preg_match('/^[a-z_]+(?::\d+)*$/D', $event['target']) ? $base . '?record=' . rawurlencode($event['target']) : ''
                    ]
                ];
                $second = $event['name'] ?: ($event['label'] ?: Audit_describer::TYPES[$row['type']]);
                if ($event['reason'] !== '') $second = $event['reason'];
            ?>
                <tr data-record-id="<?= (int) $row['id'] ?>" data-event-reference="<?= $row['reference'] ?>"
                    data-row-view="<?= html_escape(json_encode($display, JSON_INVALID_UTF8_SUBSTITUTE | JSON_UNESCAPED_UNICODE)) ?>">
                    <td class="table-cell-view activity-main">
                        <div class="activity-description">
                            <span class="activity-icon activity-<?= $row['type'] ?>">
                                <i class="fa-solid <?= $icons[$row['type']] ?>" aria-hidden="true"></i>
                            </span>
                            <div>
                                <button type="button" class="js-view" data-bs-toggle="modal" data-bs-target="#viewModal"
                                    aria-label="View <?= html_escape($event['title']) ?> · <?= $row['reference'] ?>">
                                    <?= html_escape($event['title']) ?>
                                </button>
                                <div class="activity-caption">
                                    <span><?= html_escape($second) ?></span>
                                    <?php if ($event['count']): ?>
                                        <small><?= $event['count'] ?> <?= $event['count'] === 1 ? 'change' : 'changes' ?></small>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="table-cell-view activity-user">
                        <a href="<?= html_escape($url(['actor'=>(string) $row['actor_id']])) ?>" title="Filter by this user"><?= html_escape($row['actor_name']) ?></a>
                        <span><?= html_escape($address) ?></span>
                    </td>
                    <td class="table-cell-view activity-time">
                        <time datetime="<?= html_escape($row['timestamp']) ?>"><?= $stamp->format('M j, Y') ?>
                            <span><?= $stamp->format('g:i:s A') ?></span>
                        </time>
                    </td>
                    <td class="table-cell-view activity-outcome">
                        <span class="activity-badge is-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span>
                    </td>
                    <td class="table-cell-view activity-open" title="View activity record">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>
        <?php require APPPATH . 'view/reusable_components/table_footer.php'; ?>
    </div>
</section>
