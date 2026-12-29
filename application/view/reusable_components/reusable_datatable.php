<?php
// Centralized search → filters → table → pagination component.
// Inputs: dt_rows/cells/buttons, dt_columns, dt_filters, dt_path and metadata.
$dt_limit = max(1, (int) $dt_limit);
$dt_pages = max(1, (int) ceil($dt_total / $dt_limit));
$dt_page = max(1, min((int) $dt_page, $dt_pages));
$dt_filter_values = $dt_filter_values ?? ['status' => $dt_filter];
$dt_sort = $dt_sort ?? '';
$dt_dir = $dt_dir ?? 'asc';
$dt_sortable = $dt_sortable ?? [];
$dt_show_actions = $dt_show_actions ?? TRUE;
$dt_create_form = $dt_create_form ?? '#editForm';
$dt_filter_labels = $dt_filter_labels ?? [];
$dt_extra_params = $dt_extra_params ?? [];
// An empty numeric selector arrives as integer zero. The string "0" can be
// an explicit Inactive filter and must still be clearable.
$dt_filter_defaults = ($dt_filter_defaults ?? []) + ['period' => 'all'];
$dt_filtered = $dt_q !== '';
foreach ($dt_filter_values as $field => $value) {
    if ($value === 0 && !isset($dt_filters[$field][0]))
        $dt_filter_values[$field] = $value = '';
    if ((string) $value !== (string) ($dt_filter_defaults[$field] ?? ''))
        $dt_filtered = TRUE;
}
$dt_clear_params = $dt_extra_params + ['sort' => $dt_sort, 'dir' => $dt_dir, 'limit' => $dt_limit];
$requestedLayout = $dt_extra_params['layout'] ?? 'table';
$dt_layout = $requestedLayout === 'grid' ? 'grid' :
    (($requestedLayout === 'folder' && !empty($dt_folder_browser)) ? 'folder' : 'table');
// Hardcopy documents appear at a Location (or at a hierarchy dead end).
// Softcopy categories can hold files directly, even alongside subfolders.
// The All Documents virtual folder always lists the complete authorized set.
// The tree can display document rows nested at any depth (including root),
// so global pagination remains available for the permission-scoped result set.
$dt_folder_show_documents = TRUE;
$dt_link = function ($page, $sortOverride = NULL, $dirOverride = NULL, $layoutOverride = NULL) use ($dt_path, $dt_q, $dt_filter_values, $dt_limit, $dt_sort, $dt_dir, $dt_extra_params) {
    $params = array_merge($dt_extra_params, ['q' => $dt_q], $dt_filter_values, [
        'page' => $page,
        'limit' => $dt_limit,
        'sort' => $sortOverride ?? $dt_sort,
        'dir' => $dirOverride ?? $dt_dir
    ]);
    if ($layoutOverride !== NULL) $params['layout'] = $layoutOverride;
    return site_url($dt_path) . '?' . http_build_query($params);
};
?>
<div class="workspace-card record-register" data-live-table>
    <div class="table-toolbar<?= empty($dt_folder_browser) ? '' : ' document-tools' ?>">
        <form id="tableFilter" class="table-search" method="get" action="<?= site_url($dt_path) ?>" autocomplete="off">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input class="form-control" name="q" aria-label="<?= html_escape($dt_search_label ?? 'Search records') ?>"
                placeholder="<?= html_escape($dt_search_label ?? 'Search records...') ?>"
                value="<?= html_escape($dt_q) ?>" autocomplete="off">
            <input type="hidden" name="page" value="1">
            <input type="hidden" name="sort" value="<?= html_escape($dt_sort) ?>">
            <input type="hidden" name="dir" value="<?= html_escape($dt_dir) ?>">
            <?php foreach ($dt_extra_params as $key => $value): ?>
                <input type="hidden" name="<?= html_escape($key) ?>" value="<?= html_escape($value) ?>">
            <?php endforeach; ?>
        </form>
        <?php if (!empty($dt_toolbar_view)): ?>
            <?php $this->load->view($dt_toolbar_view, $dt_toolbar_data ?? []); ?>
        <?php endif; ?>
        <?php if (!empty($dt_create)): ?>
            <button type="button" class="btn btn-primary text-nowrap<?= $dt_create_form === '' ? '' : ' js-edit' ?>" data-bs-toggle="modal"
                data-bs-target="#editModal" <?= $dt_create_form === '' ? 'data-new-request' : 'data-target="' . html_escape($dt_create_form) . '" data-record="{}"' ?>
                data-title="<?= html_escape($dt_create) ?>" aria-label="<?= html_escape($dt_create) ?>">
                <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>
                <?php if (!empty($dt_folder_browser)): ?>
                    <span class="table-create-label"><?= html_escape($dt_create) ?></span>
                    <span class="table-create-short" aria-hidden="true">Add</span>
                <?php else: ?>
                    <?= html_escape($dt_create) ?>
                <?php endif; ?>
            </button>
        <?php endif; ?>
        <?php foreach (($dt_toolbar_actions ?? []) as $toolbarAction): ?>
            <a class="btn btn-<?= html_escape($toolbarAction['intent'] ?? 'light') ?> text-nowrap"
                href="<?= html_escape(site_url($toolbarAction['url'])) ?>"
                aria-label="<?= html_escape($toolbarAction['label']) ?>" title="<?= html_escape($toolbarAction['label']) ?>">
                <i class="<?= html_escape($toolbarAction['icon'] ?? 'fa-solid fa-arrow-up-right-from-square') ?>" aria-hidden="true"></i>
                <?php if (!empty($toolbarAction['short_label'])): ?>
                    <span class="table-create-label"><?= html_escape($toolbarAction['label']) ?></span>
                    <span class="table-create-short" aria-hidden="true"><?= html_escape($toolbarAction['short_label']) ?></span>
                <?php else: ?>
                    <span><?= html_escape($toolbarAction['label']) ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
        <?php if (!empty($dt_folder_browser)): ?>
            <?php $this->load->view('reusable_components/document_layout_switcher', [
                'activeLayout' => $dt_layout,
                'layoutLink' => static fn($target) => $dt_link($dt_page, NULL, NULL, $target)
            ]); ?>
        <?php endif; ?>
    </div>
    <div class="table-filters">
        <?php foreach ($dt_filters as $field => $options): ?>
            <select form="tableFilter" class="form-select" name="<?= html_escape($field) ?>"
                aria-label="<?= html_escape($dt_filter_labels[$field] ?? ucfirst($field)) ?>" data-auto-submit autocomplete="off">
                <?php foreach ($options as $value => $label): ?>
                    <option value="<?= html_escape((string) $value) ?>" <?= (string) ($dt_filter_values[$field] ?? '') === (string) $value ? 'selected' : '' ?>><?= html_escape($label) ?></option>
                <?php endforeach; ?>
            </select>
        <?php endforeach; ?>
        <?php if (!empty($dt_date_filters)): ?>
            <?php require __DIR__ . '/table_dates.php'; ?>
        <?php endif; ?>

        <a class="btn btn-light" data-table-clear <?= !$dt_filtered ? 'hidden' : '' ?>
            href="<?= html_escape(site_url($dt_path) . '?' . http_build_query($dt_clear_params)) ?>">Clear</a>
    </div>
    <div class="table-update-status" data-table-status role="status" aria-live="polite" hidden></div>
    <div data-table-results data-page="<?= (int) $dt_page ?>">
        <?php if ($dt_layout === 'folder'): ?>
            <?php $this->load->view('reusable_components/document_folder_list', compact(
                'dt_folder_browser',
                'dt_folder_domain',
                'dt_path',
                'dt_extra_params',
                'dt_q',
                'dt_filter_values',
                'dt_limit',
                'dt_sort',
                'dt_dir',
                'dt_total',
                'dt_columns',
                'dt_rows',
                'dt_folder_show_documents',
                'dt_create'
            )); ?>
        <?php elseif ($dt_layout === 'grid'): ?>
            <div class="document-card-grid p-3" data-record-layout="grid">
                <?php if (!$dt_rows): ?>
                    <p class="empty-state mb-0" role="status">
                        <strong><?= $dt_filtered ? 'No matching records' : 'No records yet' ?></strong>
                        <span
                            class="empty-hint"><?= $dt_filtered ? 'Try another search or clear the filters above.' : 'Records will appear here when they are added.' ?></span>
                    </p><?php endif; ?>
                <?php foreach ($dt_rows as $dt_row): ?>
                    <article class="document-record-card" data-record-id="<?= (int) $dt_row['id'] ?>">
                        <h3 class="fs-6 fw-bold mb-3">
                            <?= html_escape($dt_row['cells']['title'] ?? $dt_row['cells']['name'] ?? 'Document') ?>
                        </h3>
                        <dl class="detail-grid mb-3">
                            <?php foreach ($dt_columns as $key => $label):
                                if ($key === 'title')
                                    continue; ?>
                                <dt><?= html_escape($label) ?></dt>
                                <dd><?= html_escape($dt_row['cells'][$key] ?? '—') ?></dd>
                            <?php endforeach; ?>
                        </dl>
                        <?php if ($dt_show_actions): ?>
                            <div class="table-actions">
                                <?php $this->load->view('reusable_components/record_actions', ['dt_row' => $dt_row]); ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="table-responsive" data-record-layout="table">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <?php foreach ($dt_columns as $key => $label): ?>
                                <th scope="col" data-column="<?= html_escape($key) ?>"
                                    <?= $dt_sort === $key ? 'aria-sort="' . ($dt_dir === 'asc' ? 'ascending' : 'descending') . '"' : '' ?>>
                                    <?php if (in_array($key, $dt_sortable, TRUE)): ?>
                                        <?php $nextDir = ($dt_sort === $key && $dt_dir === 'asc') ? 'desc' : 'asc'; ?>
                                        <a class="table-sort<?= $dt_sort === $key ? ' is-sorted' : '' ?>"
                                            href="<?= html_escape($dt_link(1, $key, $nextDir)) ?>"
                                            aria-label="Sort by <?= html_escape($label) ?>">
                                            <?= html_escape($label) ?>
                                            <i class="fa-solid <?= $dt_sort === $key
                                                ? ($dt_dir === 'asc' ? 'fa-sort-up' : 'fa-sort-down') : 'fa-sort' ?>"
                                                aria-hidden="true"></i>
                                        </a>
                                    <?php else: ?>             <?= html_escape($label) ?>         <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                            <?php if ($dt_show_actions): ?>
                                <th scope="col" class="text-end table-actions-column">Actions</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!$dt_rows): ?>
                            <tr>
                                <td colspan="<?= count($dt_columns) + (int) $dt_show_actions ?>">
                                    <div class="empty-state" role="status">
                                        <i class="fa-regular fa-folder-open d-block fs-4 mb-2" aria-hidden="true"></i>
                                        <strong><?= $dt_filtered ? 'No matching records' : 'No records yet' ?></strong>
                                        <span
                                            class="empty-hint"><?= $dt_filtered ? 'Try another search or clear the filters above.' : 'Records will appear here when they are added.' ?></span>
                                    </div>
                                </td>
                            </tr>
                        <?php endif; ?>
                        <?php foreach ($dt_rows as $dt_row): ?>
                            <?php $rowCanView = $dt_show_actions && !empty($dt_row['display']);
                            $rowTitle = (string) ($dt_row['cells']['title'] ??
                                $dt_row['cells']['name'] ?? $dt_row['cells']['reference'] ?? 'View Details'); ?>
                            <tr data-record-id="<?= (int) $dt_row['id'] ?>" <?= $rowCanView ?
                                   'data-row-view="' . html_escape(json_encode($dt_row['display'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PARTIAL_OUTPUT_ON_ERROR)) . '"' .
                                   ' data-row-title="' . html_escape($rowTitle) . '"' : '' ?>>
                                <?php foreach ($dt_columns as $key => $label): ?>
                                    <td data-column="<?= html_escape($key) ?>" data-label="<?= html_escape($label) ?>"
                                        <?= preg_match('/(^|_)(date|time|created|updated|modified|assigned|submitted|timestamp)(_|$)/', $key) ? 'data-date-value' : '' ?> <?= $rowCanView ? 'class="table-cell-view"' . ($key === array_key_first($dt_columns)
                                                            ? ' tabindex="0" role="button" aria-label="View ' . html_escape($rowTitle) . ' details"' : '') : '' ?>>
                                        <?php $value = $dt_row['cells'][$key] ?? ''; ?>
                                        <?php if (in_array($key, $dt_badges ?? [], TRUE)): ?>
                                            <span
                                                class="badge-status status-<?= html_escape(preg_replace('/[^a-z0-9-]+/', '-', strtolower((string) $value))) ?>"><?= html_escape((string) $value === '0' ? 'Inactive' : ((string) $value === '1' ? 'Active' : ucwords(str_replace('_', ' ', (string) $value)))) ?></span>
                                        <?php else: ?>
                                            <?= html_escape((string) ($value === '' || $value === NULL ? '—' : $value)) ?>
                                        <?php endif; ?>
                                    </td>
                                <?php endforeach; ?>
                                <?php if ($dt_show_actions): ?>
                                    <td class="table-actions-cell">
                                        <div class="table-actions">
                                            <?php $this->load->view('reusable_components/record_actions', ['dt_row' => $dt_row]); ?>
                                        </div>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
        <?php require __DIR__ . '/table_footer.php'; ?>
    </div>
</div>
