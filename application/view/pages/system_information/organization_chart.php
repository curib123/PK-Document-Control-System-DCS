<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<section id="organization-chart" class="org-chart workspace-card" aria-labelledby="org-title"
    data-chart-url="<?= site_url('system-information/about/chart') ?>"
    data-photo-url="<?= site_url('system-information/about/photo') ?>">
    <div class="org-heading">
        <span class="info-icon"><i class="fa-solid fa-sitemap" aria-hidden="true"></i></span>
        <div>
            <h2 id="org-title">Organizational Structure</h2>
            <div id="org-summary"></div>
        </div>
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
                    <?php if ($action === 'fit'): ?><span id="org-zoom">100%</span>
                    <?php else: ?><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i><?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="org-stage" tabindex="0" role="region" aria-label="Organization chart" aria-describedby="org-instructions">
        <div class="org-tree"></div>
        <div class="org-empty" hidden>
            <i class="fa-solid fa-people-group" aria-hidden="true"></i>
            <p>No organizational members have been published.</p>
        </div>
    </div>
    <div class="org-footer">
        <span id="org-instructions">Drag the background to pan. Select a member for details.</span>
        <span id="org-status" role="status"></span>
    </div>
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
    <script id="org-data" type="application/json"><?= json_encode($org_chart, JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
    <noscript>Enable JavaScript to explore the organizational chart.</noscript>
</section>
