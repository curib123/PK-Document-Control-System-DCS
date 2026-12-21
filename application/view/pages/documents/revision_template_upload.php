<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$csrfName = $this->security->get_csrf_token_name();
$csrfValue = $this->security->get_csrf_hash();
?>
<?php if (empty($modal_mode)): ?><main class="container py-4" style="max-width: 760px"><?php endif; ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body p-4 p-lg-5">
            <p class="text-uppercase text-secondary small fw-semibold mb-2">Request <?= html_escape($request['reference']) ?></p>
            <h1 class="h3 mb-2">Upload Editable Revision Template</h1>
            <p class="text-secondary mb-4">
                The requester will be able to download this file once, within 24 hours of the expiry time you set.
            </p>
            <div class="rounded border bg-light p-3 mb-4">
                <strong><?= html_escape($request['document_title']) ?></strong>
                <?php $payload = json_decode((string) $request['payload'], TRUE) ?: []; ?>
                <?php if (!empty($payload['subject'])): ?>
                    <div class="small text-secondary mt-1"><?= html_escape($payload['subject']) ?></div>
                <?php endif; ?>
            </div>
            <form method="post" enctype="multipart/form-data"
                action="<?= html_escape($upload_url) ?>"
                <?php if (empty($modal_mode)): ?>data-confirm="Upload this editable revision template for the requester?"<?php endif; ?>>
                <input type="hidden" name="confirmed" value="<?= empty($modal_mode) ? 'no' : 'yes' ?>">
                <input type="hidden" name="<?= html_escape($csrfName) ?>" value="<?= html_escape($csrfValue) ?>">
                <div class="mb-3">
                    <label class="form-label" for="revisionTemplateFile">Editable template <span class="text-danger">(required)</span></label>
                    <input class="form-control" type="file" id="revisionTemplateFile" name="template_file"
                        accept=".docx,.xlsx,.txt" required>
                    <div class="form-text">Word (.docx), Excel (.xlsx), or text (.txt), up to 15 MB.</div>
                </div>
                <div class="mb-4">
                    <label class="form-label" for="revisionTemplateExpiry">Download expiry <span class="text-danger">(required)</span></label>
                    <input class="form-control" type="datetime-local" id="revisionTemplateExpiry" name="template_expires_on"
                        min="<?= html_escape($expiry_min) ?>" max="<?= html_escape($expiry_max) ?>" required>
                    <div class="form-text">Choose a time within the next 24 hours, Philippine time.</div>
                </div>
                <div class="d-flex justify-content-end gap-2">
                    <a class="btn btn-light" href="<?= html_escape($cancel_url) ?>">Cancel</a>
                    <button class="btn btn-primary" type="submit">
                        <i class="fa-solid fa-upload me-1" aria-hidden="true"></i> Upload Template
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php if (empty($modal_mode)): ?></main><?php endif; ?>
