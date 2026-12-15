<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<?php if ($chart_admin): ?>
    <a class="org-back" href="<?= site_url('admin/system-information') ?>"><i class="fa-solid fa-arrow-left me-2" aria-hidden="true"></i>Manage System Information</a>
<?php endif; ?>
<section id="organization-chart" class="org-chart workspace-card" aria-labelledby="org-title"
    data-chart-url="<?= site_url('system-information/about/chart') ?>"
    data-photo-url="<?= site_url('system-information/about/photo') ?>">
    <div class="org-heading">
        <span class="info-icon"><i class="fa-solid fa-sitemap" aria-hidden="true"></i></span>
        <div>
            <?php if ($chart_admin): ?><h1 id="org-title">Organizational Structure</h1>
            <?php else: ?><h2 id="org-title">Organizational Structure</h2><?php endif; ?>
            <div id="org-summary"></div>
        </div>
        <?php if ($chart_admin): ?>
            <button type="button" class="btn btn-primary btn-sm" id="org-add"><i class="fa-solid fa-plus me-1" aria-hidden="true"></i> Add member</button>
        <?php endif; ?>
    </div>
    <div class="org-toolbar">
        <label class="org-search">
            <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
            <input type="search" id="org-search" placeholder="Find a member or department" aria-label="Find a member, job or department" autocomplete="off">
            <span id="org-matches" aria-live="polite"></span>
        </label>
        <div class="org-tools" role="group" aria-label="Chart controls">
            <?php foreach ([
                'collapse'=>['Collapse all','fa-angles-up'], 'expand'=>['Expand all','fa-angles-down'],
                'out'=>['Zoom out','fa-minus'], 'fit'=>['Fit chart','fa-compress'],
                'in'=>['Zoom in','fa-plus'], 'fullscreen'=>['Fullscreen','fa-expand']
            ] as $action=>[$label,$icon]): ?>
                <button type="button" data-tool="<?= $action ?>" aria-label="<?= $label ?>" title="<?= $label ?>">
                    <?php if ($action === 'fit'): ?>Fit <span id="org-zoom">100%</span>
                    <?php else: ?><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="org-stage" tabindex="0" role="region" aria-label="Organization chart" aria-describedby="org-instructions">
        <div class="org-tree"></div>
        <?php if ($chart_admin): ?>
            <span id="org-root-zone" hidden>Move to top level</span>
            <span id="org-drag-label" hidden></span>
        <?php endif; ?>
        <div class="org-empty" hidden>
            <i class="fa-solid fa-people-group" aria-hidden="true"></i>
            <p><?= $chart_admin ? 'Add a member to start your organizational chart.' : 'No organizational members have been published.' ?></p>
        </div>
    </div>
    <div class="org-footer">
        <span id="org-instructions"><?= $chart_admin
            ? 'Select a member to edit. Drop on a card to change manager, or on its left or right edge to reorder.'
            : 'Drag the background to pan. Select a member for details.' ?></span>
        <span id="org-status" role="status"></span>
    </div>
    <?php if ($chart_admin): ?>
        <?php $this->load->view('pages/system_information/organization_editor'); ?>
    <?php else: ?>
    <dialog class="org-dialog" id="org-details" aria-labelledby="org-person-name">
        <div class="org-dialog-heading">
            <div id="org-person-photo"></div>
            <h3 id="org-person-name"></h3>
            <button class="btn-close" type="button" aria-label="Close" data-org-close></button>
        </div>
        <dl class="info-fields">
            <div><dt>Job position</dt><dd id="org-person-job"></dd></div>
            <div><dt>Department</dt><dd id="org-person-dept"></dd></div>
            <div><dt>Reports to</dt><dd id="org-person-manager"></dd></div>
            <div><dt>Direct reports</dt><dd id="org-person-reports"></dd></div>
        </dl>
    </dialog>
    <?php endif; ?>
    <script id="org-data" type="application/json"><?= json_encode($org_chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
    <noscript>Enable JavaScript to explore the organizational chart.</noscript>
</section>
