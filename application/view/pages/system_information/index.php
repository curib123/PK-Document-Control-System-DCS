<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$icons = ['contact'=>'fa-address-book', 'about'=>'fa-building', 'user-guide'=>'fa-book-open', 'dfd'=>'fa-diagram-project'];
$fields = System_information_service::FIELDS[$section] ?? [];
?>
<article class="system-info workspace-card" aria-labelledby="information-title">
    <header>
        <span class="info-icon"><i class="fa-solid <?= $icons[$section] ?>" aria-hidden="true"></i></span>
        <div class="info-description">
            <h1 id="information-title"><?= html_escape($title) ?></h1>
            <?php if (isset($org_chart)): ?>
                <p data-org-date <?= !$content && !$org_chart['members'] ? 'hidden' : '' ?>>
                    Updated <span class="info-date"><?= html_escape($org_chart['updated_at']) ?></span>
                </p>
            <?php elseif ($content && $updated_at): ?>
                <p><?php if (!$fields): ?><?= html_escape($content['original_name']) ?> · <?= number_format(max(1, ceil($content['size'] / 1024))) ?> KB · <?php endif; ?>
                    Updated <span class="info-date"><?= date('M j, Y', strtotime($updated_at)) ?></span></p>
            <?php endif; ?>
        </div>
        <?php if (!$fields && $content): ?>
            <a class="btn btn-primary btn-sm" href="<?= site_url('system-information/' . $section . '/pdf') ?>"
                data-info-pdf="<?= html_escape($title) ?>" aria-controls="info-reader">
                <i class="fa-solid fa-expand me-1" aria-hidden="true"></i> Fullscreen
            </a>
        <?php endif; ?>
    </header>
    <?php if (!$content && $section !== 'about'): ?>
        <p class="info-empty"><?= match ($section) {
            'contact' => 'No contact details have been published.',
            default => 'No PDF has been published.'
        } ?></p>
    <?php elseif ($fields && $content): ?>
        <dl class="info-fields info-<?= $section ?>">
            <?php foreach ($fields as $field=>[$label]):
                if (!isset($content[$field])) continue;
                $value = $content[$field]; ?>
                <div>
                    <dt><?= html_escape($label) ?></dt>
                    <dd><?php if ($field === 'email'): ?><a href="mailto:<?= html_escape($value) ?>"><?= html_escape($value) ?></a><?php
                        elseif ($field === 'phone'): ?><a href="tel:<?= html_escape(preg_replace('/[^0-9+]/', '', $value)) ?>"><?= html_escape($value) ?></a><?php
                        else: ?><?= html_escape($value) ?><?php endif; ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>
    <?php elseif (!$fields): ?>
        <div id="info-reader"></div>
    <?php endif; ?>
</article>
<?php if (isset($org_chart)) $this->load->view('pages/system_information/organization_chart', [
    'org_chart'=>$org_chart, 'chart_admin'=>FALSE
]); ?>
