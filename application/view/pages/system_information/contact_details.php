<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$icons = [
    'contact_name'=>'fa-user', 'email'=>'fa-envelope', 'phone'=>'fa-phone',
    'office_hours'=>'fa-clock', 'address'=>'fa-location-dot'
];
?>
<?php if (!$contacts): ?>
    <p class="info-empty">No contact details have been published.</p>
<?php endif; ?>
<?php foreach ($contacts as $contact): ?>
    <dl class="info-fields info-contact">
        <?php foreach (System_information_service::FIELDS['contact'] as $field=>[$label]):
            $value = $contact[$field] ?? '';
            if (!is_string($value) || trim($value) === '') continue;
            $href = match ($field) {
                'email' => 'mailto:' . $value,
                'phone' => 'tel:' . preg_replace('/[^0-9+]/', '', $value),
                default => NULL
            };
        ?>
            <div data-contact-field="<?= $field ?>">
                <dt>
                    <?php if ($compact): ?><i class="fa-solid <?= $icons[$field] ?>" aria-hidden="true"></i><?php endif; ?>
                    <span class="<?= $compact ? 'visually-hidden' : '' ?>"><?= html_escape($label) ?></span>
                </dt>
                <dd><?php if ($href): ?><a href="<?= html_escape($href) ?>"><?= html_escape($value) ?></a><?php
                    else: ?><?= html_escape($value) ?><?php endif; ?></dd>
            </div>
        <?php endforeach; ?>
    </dl>
<?php endforeach; ?>
