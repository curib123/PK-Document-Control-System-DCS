<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<dialog id="org-editor" class="org-dialog" aria-labelledby="org-editor-title">
    <form method="post" action="<?= site_url('admin/system-information/organization') ?>"
          data-csrf-name="<?= $this->security->get_csrf_token_name() ?>"
          data-csrf-cookie="<?= html_escape(config_item('cookie_prefix') . config_item('csrf_cookie_name')) ?>"
          data-csrf-token="<?= $this->security->get_csrf_hash() ?>">
        <div class="org-dialog-heading">
            <h3 id="org-editor-title">Add member</h3>
            <button class="btn-close" type="button" aria-label="Close" data-org-close></button>
        </div>
        <fieldset class="org-form-fields">
            <div class="org-photo-picker">
                <div id="org-photo-preview"></div>
                <div>
                    <label class="btn btn-light btn-sm" for="org-photo">
                        <i class="fa-solid fa-camera me-1" aria-hidden="true"></i> Choose photo
                        <input class="visually-hidden" type="file" id="org-photo" accept="image/jpeg,image/png,image/webp">
                    </label>
                    <button class="btn btn-link btn-sm" type="button" id="org-clear-photo" hidden>Remove photo</button>
                    <div class="form-text">JPG, PNG or WebP up to 10 MB. Leave blank to use initials.</div>
                </div>
            </div>
            <?php foreach (Organization_service::FIELDS as $field=>[$label,$length]): ?>
                <div class="<?= $field === 'name' ? 'org-wide' : '' ?>">
                    <label class="form-label" for="org-<?= $field ?>"><?= html_escape($label) ?></label>
                    <input class="form-control" id="org-<?= $field ?>" name="<?= $field ?>" maxlength="<?= $length ?>"
                        <?= $field === 'department' ? 'list="org-departments"' : '' ?> autocomplete="off" required>
                </div>
            <?php endforeach; ?>
            <datalist id="org-departments"></datalist>
            <div>
                <label class="form-label" for="org-manager">Reports to</label>
                <select class="form-select" id="org-manager" name="manager_id"></select>
            </div>
            <div>
                <label class="form-label" for="org-order">Display order</label>
                <select class="form-select" id="org-order" name="before_id"></select>
            </div>
        </fieldset>
        <p id="org-removal" hidden></p>
        <div id="org-error" role="alert" hidden></div>
        <div class="org-dialog-actions">
            <button class="btn btn-outline-danger me-auto" id="org-remove" type="button">Remove</button>
            <button class="btn btn-light" id="org-cancel" type="button" data-org-close>Cancel</button>
            <button class="btn btn-primary" type="submit" id="org-save">Save member</button>
        </div>
    </form>
</dialog>
