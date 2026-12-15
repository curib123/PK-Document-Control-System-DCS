<?php $datePeriod = $dt_filter_values['period'] ?? 'all'; ?>
<label class="table-date-filter small text-secondary" for="tablePeriod">
    <select form="tableFilter" id="tablePeriod" class="form-select" name="period" aria-label="Date range" data-date-period
        autocomplete="off">
        <?php foreach ([
            'all' => 'All time',
            'day' => 'Today',
            'week' => 'This week',
            'month' => 'This month',
            'year' => 'This year',
            'custom' => 'Custom range'
        ] as $value => $label): ?>
            <option value="<?= $value ?>" <?= $datePeriod === $value ? 'selected' : '' ?>><?= html_escape($label) ?>
            </option>
        <?php endforeach; ?>
    </select>
</label>
<?php foreach (['from' => 'Start date', 'to' => 'End date'] as $field => $label): ?>
    <label class="table-date-filter small text-secondary" data-date-custom <?= $datePeriod !== 'custom' ? 'hidden' : '' ?>><?= $label ?>
        <input class="form-control" type="date" form="tableFilter" name="<?= $field ?>" <?= $datePeriod !== 'custom' ? 'disabled' : '' ?> value="<?= html_escape($dt_filter_values[$field] ?? '') ?>" autocomplete="off">
    </label>
<?php endforeach; ?>
