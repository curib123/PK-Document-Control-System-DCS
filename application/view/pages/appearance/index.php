<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$palette = $appearance['color_theme'] === 'default'
    ? Theme_service::DEFAULT_PALETTE
    : Theme_service::palette($appearance['brand_color']);
$csrfName = $this->security->get_csrf_token_name();
$csrfValue = $this->security->get_csrf_hash();
?>
<section class="theme-builder<?= !empty($embedded) ? ' theme-builder-embedded' : ' workspace-card' ?>" aria-labelledby="themeBuilderTitle">
    <header class="theme-builder-header">
        <div>
            <?php if (empty($embedded)): ?><span class="theme-builder-kicker">System appearance</span><?php endif; ?>
            <h1 id="themeBuilderTitle"<?= !empty($embedded) ? ' class="visually-hidden"' : '' ?>>Theme Builder</h1>
            <p>Choose a brand color for buttons, links, highlights, and document headers throughout the system.</p>
        </div>
        <form method="post" action="<?= site_url('admin/theme/save') ?>" data-confirm="Restore the original Ruby Luxe color theme?">
            <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfValue ?>">
            <input type="hidden" name="confirmed" value="no">
            <input type="hidden" name="version" value="<?= (int) $appearance['version'] ?>">
            <button class="btn btn-light theme-reset" type="submit" name="reset_color_theme" value="1"
                aria-label="Reset to default color theme"
                title="<?= $appearance['color_theme'] === 'custom' ? 'Reset to default color theme' : 'Default color theme is already active' ?>"
                <?= $appearance['color_theme'] === 'default' ? 'disabled' : '' ?>>
                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
            </button>
        </form>
    </header>

    <form class="theme-builder-form" method="post" action="<?= site_url('admin/theme/save') ?>"
        data-confirm="Apply this color theme across the system?">
        <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfValue ?>">
        <input type="hidden" name="confirmed" value="no">
        <input type="hidden" name="version" value="<?= (int) $appearance['version'] ?>">

        <fieldset class="theme-color-fieldset">
            <legend>Brand color</legend>
            <p class="text-secondary">Pick any color or enter its six-digit HEX value. The builder creates matching shades for the interface.</p>
            <div class="theme-color-controls">
                <label class="theme-color-picker-label" for="themeColorPicker">Choose color</label>
                <input type="color" class="form-control form-control-color" id="themeColorPicker"
                    value="<?= html_escape($appearance['brand_color']) ?>" aria-label="Choose brand color">
                <label class="visually-hidden" for="themeColorHex">Brand color HEX value</label>
                <input type="text" class="form-control theme-color-hex" id="themeColorHex" name="brand_color"
                    value="<?= html_escape($appearance['brand_color']) ?>" pattern="#[A-Fa-f0-9]{6}"
                    maxlength="7" spellcheck="false" autocomplete="off" aria-describedby="themeColorHelp" required>
                <button class="btn btn-primary" type="submit">
                    <i class="fa-solid fa-palette me-1" aria-hidden="true"></i> Apply theme
                </button>
            </div>
            <div id="themeColorHelp" class="form-text">Example: #C9224D</div>
        </fieldset>

        <div class="theme-preview" aria-live="polite">
            <div class="theme-preview-heading">
                <h2>Brand shade preview</h2>
                <span><?= $appearance['color_theme'] === 'custom' ? 'Custom color theme' : 'Default Ruby Luxe theme' ?></span>
            </div>
            <div class="theme-swatches" id="themeSwatches">
                <?php foreach ($palette as $shade=>$color): ?>
                    <div class="theme-swatch" data-shade="<?= (int) $shade ?>">
                        <span class="theme-swatch-color" style="background-color: <?= html_escape($color) ?>"></span>
                        <span class="theme-swatch-label">Brand <?= (int) $shade ?></span>
                        <code><?= html_escape($color) ?></code>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </form>
</section>
