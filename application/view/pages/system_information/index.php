<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$labels = System_information_service::SECTIONS;
$fields = System_information_service::FIELDS;
$csrfName = $this->security->get_csrf_token_name();
$csrfValue = $this->security->get_csrf_hash();
?>
<div class="system-info">
    <h1 class="visually-hidden"><?= html_escape($title) ?></h1>
    <?php foreach (['contact'=>'fa-address-book', 'about'=>'fa-building'] as $key=>$icon):
        $content = $sections[$key]['content'] ?? [];
    ?>
        <section class="workspace-card info-card" aria-labelledby="heading-<?= $key ?>">
            <header>
                <span class="info-icon"><i class="fa-solid <?= $icon ?>" aria-hidden="true"></i></span>
                <h2 id="heading-<?= $key ?>"><?= html_escape($labels[$key]) ?></h2>
                <?php if ($can_edit): ?>
                    <button class="btn btn-light btn-sm" type="button" data-bs-toggle="modal"
                        data-bs-target="#edit-<?= $key ?>" aria-label="Edit <?= html_escape($labels[$key]) ?>">
                        <i class="fa-solid fa-pen me-1" aria-hidden="true"></i> Edit
                    </button>
                <?php endif; ?>
            </header>
            <?php if ($content): ?>
                <dl class="info-fields">
                    <?php foreach ($fields[$key] as $field=>[$label]):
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
            <?php else: ?>
                <p class="info-empty"><?= $key === 'contact' ? 'No contact details have been published.' : 'No organization information has been published.' ?></p>
            <?php endif; ?>
        </section>
    <?php endforeach; ?>
    <section class="workspace-card info-library" aria-labelledby="info-library-heading">
        <h2 id="info-library-heading">Reference documents</h2>
        <?php foreach (['user-guide','dfd'] as $key):
            $file = $sections[$key]['content'] ?? [];
            $label = $labels[$key]; ?>
            <article class="info-document">
                <span class="info-icon"><i class="fa-solid fa-file-pdf" aria-hidden="true"></i></span>
                <div class="info-description">
                    <h3><?= html_escape($label) ?></h3>
                    <?php if ($file): ?>
                        <p><?= html_escape($file['original_name']) ?> · <?= number_format(max(1, ceil($file['size'] / 1024))) ?> KB
                            · Updated <?= date('M j, Y', strtotime($sections[$key]['updated_at'])) ?></p>
                    <?php else: ?>
                        <p>No PDF has been published.</p>
                    <?php endif; ?>
                </div>
                <?php if ($can_edit || $file): ?>
                    <div class="info-controls">
                        <?php if ($file): ?>
                            <a class="btn btn-primary btn-sm" href="<?= site_url('system-information/' . $key . '/pdf') ?>"
                                data-info-pdf="<?= html_escape($label) ?>" aria-label="View <?= html_escape($label) ?> PDF">
                                <i class="fa-regular fa-eye me-1" aria-hidden="true"></i> View PDF
                            </a>
                        <?php endif; ?>
                        <?php if ($can_edit): ?>
                            <button type="button" class="btn btn-light btn-sm" data-bs-toggle="modal" data-bs-target="#edit-<?= $key ?>"
                                aria-label="<?= $file ? 'Manage' : 'Upload' ?> <?= html_escape($label) ?> PDF">
                                <i class="fa-solid <?= $file ? 'fa-pen' : 'fa-upload' ?> me-1" aria-hidden="true"></i>
                                <?= $file ? 'Manage' : 'Upload PDF' ?>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
</div>

<?php if ($can_edit): ?>
    <?php foreach ($labels as $key=>$label):
        $pdf = !isset($fields[$key]);
        $content = $sections[$key]['content'] ?? [];
        $verb = !$pdf ? 'Edit' : ($content ? 'Manage' : 'Upload');
    ?>
        <div class="modal fade" id="edit-<?= $key ?>" tabindex="-1" data-bs-backdrop="static"
            aria-labelledby="editor-title-<?= $key ?>" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable <?= $pdf ? '' : 'modal-lg' ?>">
                <form class="modal-content" method="post" action="<?= site_url('admin/system-information/' . $key . '/save') ?>"
                    <?= $pdf ? 'enctype="multipart/form-data"' : '' ?> data-confirm="Publish changes to <?= html_escape($label) ?> for all signed-in users?">
                    <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfValue ?>">
                    <input type="hidden" name="confirmed" value="no">
                    <input type="hidden" name="version" value="<?= (int) ($sections[$key]['version'] ?? 0) ?>">
                    <div class="modal-header">
                        <h2 id="editor-title-<?= $key ?>" class="modal-title fs-6"><?= $verb ?> <?= html_escape($label) ?></h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <?php if ($pdf): ?>
                            <?php if ($content): ?>
                                <p class="text-break">Current file <strong><?= html_escape($content['original_name']) ?></strong></p>
                            <?php endif; ?>
                            <label class="form-label" for="pdf-<?= $key ?>"><?= $content ? 'Replacement PDF' : 'PDF file' ?></label>
                            <input class="form-control" id="pdf-<?= $key ?>" type="file" name="pdf" accept=".pdf,application/pdf" required>
                            <div class="form-text">Choose a PDF up to 15 MB without password protection.</div>
                        <?php else: ?>
                            <div class="row g-3">
                                <?php foreach ($fields[$key] as $field=>[$fieldLabel, $max, $type]): ?>
                                    <div class="<?= $key === 'contact' && $type !== 'textarea' ? 'col-md-6' : 'col-12' ?>">
                                        <label class="form-label" for="info-<?= $field ?>"><?= html_escape($fieldLabel) ?></label>
                                        <?php if ($type === 'textarea'): ?>
                                            <textarea class="form-control" name="<?= $field ?>" id="info-<?= $field ?>" maxlength="<?= $max ?>"
                                                rows="<?= $field === 'organizational_structure' ? 6 : 3 ?>"><?= html_escape($content[$field] ?? '') ?></textarea>
                                            <?php if ($field === 'organizational_structure'): ?>
                                                <div class="form-text">Use one line per role or team. Indent reporting lines with spaces.</div>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <input class="form-control" name="<?= $field ?>" id="info-<?= $field ?>" type="<?= $type ?>"
                                                maxlength="<?= $max ?>" value="<?= html_escape($content[$field] ?? '') ?>">
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="modal-footer">
                        <?php if ($pdf && $content): ?>
                            <button type="submit" name="remove" value="1" formnovalidate class="btn btn-outline-danger me-auto"
                                data-confirm="Remove the published <?= html_escape($label) ?> PDF?">Remove PDF</button>
                        <?php endif; ?>
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><?= !$pdf ? 'Save changes' : ($content ? 'Replace PDF' : 'Publish PDF') ?></button>
                    </div>
                </form>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
