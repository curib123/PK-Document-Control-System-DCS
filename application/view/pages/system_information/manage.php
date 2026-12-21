<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$labels = System_information_service::SECTIONS;
$fields = System_information_service::FIELDS;
$csrfName = $this->security->get_csrf_token_name();
$csrfValue = $this->security->get_csrf_hash();
?>
<section class="system-info workspace-card" aria-labelledby="manage-title">
    <h1 id="manage-title"><?= html_escape($title) ?></h1>
    <?php foreach ($labels as $key=>$label):
        $content = $sections[$key]['content'] ?? [];
        $pdf = !isset($fields[$key]);
        $published = $content || ($key === 'about' && $has_chart);
        $verb = $pdf ? ($content ? 'Manage' : 'Upload PDF') : ($key === 'contact' ? 'Add contact' : 'Edit info');
        $icon = $key === 'contact' ? 'fa-plus' : ($pdf && !$content ? 'fa-upload' : 'fa-pen');
    ?>
        <article class="info-row">
            <span class="info-icon"><i class="fa-solid <?= $pdf ? 'fa-file-pdf' : ($key === 'contact' ? 'fa-address-book' : 'fa-building') ?>" aria-hidden="true"></i></span>
            <div class="info-description">
                <h2><?= html_escape($label) ?></h2>
                <p><?php if (!$published): ?>Not published<?php else: ?>
                    <?php if ($pdf): ?><?= html_escape($content['original_name']) ?> · <?php endif; ?>
                    <?php if ($key === 'contact'): ?><?= count($content) === 1 ? '1 contact' : count($content) . ' contacts' ?> &middot; <?php endif; ?>
                    Updated <?= date('M j, Y', strtotime($sections[$key]['updated_at'])) ?>
                <?php endif; ?></p>
            </div>
            <div class="info-controls">
                <?php if ($published && $key !== 'login'): ?>
                    <a class="btn btn-light btn-sm" href="<?= site_url('system-information/' . $key) ?>"
                        aria-label="View <?= html_escape($label) ?>">
                        <i class="fa-regular fa-eye me-1" aria-hidden="true"></i> View
                    </a>
                <?php endif; ?>
                <?php if ($key === 'about'): ?>
                    <a class="btn btn-light btn-sm org-edit-link" href="<?= site_url('admin/system-information/organization') ?>">
                        <i class="fa-solid fa-sitemap me-1" aria-hidden="true"></i> Edit chart
                    </a>
                <?php endif; ?>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#edit-<?= $key ?>"
                    <?php if ($key === 'contact'): ?>
                        data-contact-id="new"
                    <?php else: ?>
                        aria-label="<?= $pdf ? $verb : 'Edit' ?> <?= html_escape($label) ?>"
                    <?php endif; ?>>
                    <i class="fa-solid <?= $icon ?> me-1" aria-hidden="true"></i>
                    <?= $verb ?>
                </button>
            </div>
        </article>
        <?php if ($key === 'contact' && $content): ?>
            <ul class="contact-directory" aria-label="Published contacts">
                <?php foreach ($content as $id=>$entry):
                    $name = $entry['contact_name'] ?? $entry['email'] ?? $entry['phone'] ?? $entry['address'] ?? $entry['office_hours'];
                    $details = array_diff([$entry['email'] ?? '', $entry['phone'] ?? ''], ['', $name]);
                ?>
                    <li>
                        <div class="info-description">
                            <strong><?= html_escape($name) ?></strong>
                            <?php if ($details): ?><p><?= html_escape(implode(' · ', $details)) ?></p><?php endif; ?>
                        </div>
                        <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#edit-contact"
                            data-contact-id="<?= (int) $id ?>" data-contact="<?= html_escape(json_encode($entry, JSON_THROW_ON_ERROR)) ?>"
                            aria-label="Edit <?= html_escape($name) ?>">
                            <i class="fa-solid fa-pen me-1" aria-hidden="true"></i> Edit
                        </button>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    <?php endforeach; ?>
    <article class="info-row">
        <span class="info-icon"><i class="fa-solid fa-palette" aria-hidden="true"></i></span>
        <div class="info-description">
            <h2>Appearance &amp; Theme</h2>
            <p><?= $appearance['color_theme'] === 'custom' ? 'Custom color theme' : 'Default Ruby Luxe color theme' ?>
                &middot; <?= html_escape($appearance['brand_color']) ?></p>
        </div>
        <div class="info-controls">
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#themeBuilderModal">
                <i class="fa-solid fa-palette me-1" aria-hidden="true"></i> Customize theme
            </button>
        </div>
    </article>
</section>

<div class="modal fade" id="themeBuilderModal" tabindex="-1" aria-labelledby="themeBuilderModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-6" id="themeBuilderModalTitle">Customize color theme</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <?php $this->load->view('pages/appearance/index', ['appearance'=>$appearance, 'embedded'=>TRUE]); ?>
            </div>
        </div>
    </div>
</div>

<?php foreach ($labels as $key=>$label):
    $pdf = !isset($fields[$key]);
    $content = $key === 'contact' ? [] : ($sections[$key]['content'] ?? []);
    $verb = !$pdf ? 'Edit' : ($content ? 'Manage' : 'Upload');
?>
    <div class="modal fade" id="edit-<?= $key ?>" tabindex="-1" data-bs-backdrop="static"
        aria-labelledby="editor-title-<?= $key ?>" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable <?= $pdf ? '' : 'modal-lg' ?>">
            <form class="modal-content" method="post" action="<?= site_url('admin/system-information/' . $key . '/save') ?>"
                <?= ($pdf || $key === 'login') ? 'enctype="multipart/form-data"' : '' ?>
                data-confirm="<?= $key === 'contact' ? 'Publish these contact details on the sign-in page and in System Information?' : 'Publish changes to ' . html_escape($label) . ' for all signed-in users?' ?>">
                <input type="hidden" name="<?= $csrfName ?>" value="<?= $csrfValue ?>">
                <input type="hidden" name="confirmed" value="no">
                <input type="hidden" name="version" value="<?= (int) ($sections[$key]['version'] ?? 0) ?>">
                <div class="modal-header">
                    <h2 id="editor-title-<?= $key ?>" class="modal-title fs-6"><?= $verb ?> <?= html_escape($label) ?></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php if ($key === 'contact'): ?>
                        <input type="hidden" name="contact_id" value="">
                        <p class="form-text mt-0">Anyone who opens the sign-in page can see these contact details.</p>
                    <?php endif; ?>
                    <?php if ($key === 'login'): ?>
                        <p class="form-text mt-0">These details and images appear on the public sign-in screen.</p>
                    <?php endif; ?>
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
                                            <div class="form-text">These notes appear above the organizational chart.</div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <input class="form-control" name="<?= $field ?>" id="info-<?= $field ?>" type="<?= $type ?>"
                                            maxlength="<?= $max ?>" value="<?= html_escape($content[$field] ?? '') ?>">
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($key === 'login'): ?>
                            <hr class="my-4">
                            <div class="row g-3">
                                <?php foreach ([
                                    'logo_image'=>['System logo', 'assets/images/peanut-kisses.png'],
                                    'background_image'=>['Login background image', 'assets/images/building.jpg']
                                ] as $image=>$imageSettings): ?>
                                    <div class="col-12">
                                        <label class="form-label" for="info-<?= $image ?>"><?= html_escape($imageSettings[0]) ?></label>
                                        <?php if (!empty($content[$image])): ?>
                                            <div class="mb-2">
                                                <img src="<?= base_url('assets/images/system-branding/' . html_escape($content[$image])) ?>"
                                                    alt="Current <?= html_escape(strtolower($imageSettings[0])) ?>" class="img-thumbnail"
                                                    style="max-width: <?= $image === 'logo_image' ? '220px' : '360px' ?>; max-height: 130px; object-fit: contain">
                                            </div>
                                        <?php endif; ?>
                                        <input class="form-control" id="info-<?= $image ?>" type="file" name="<?= $image ?>"
                                            accept="image/png,image/jpeg,image/webp">
                                        <div class="form-text">PNG, JPG, or WebP up to 5 MB. Leave empty to keep the current image<?= empty($content[$image]) ? ' or use the default' : '' ?>.</div>
                                        <?php if (!empty($content[$image])): ?>
                                            <label class="form-check mt-2">
                                                <input class="form-check-input" type="checkbox" name="remove_<?= $image ?>" value="1">
                                                <span class="form-check-label">Use the default image</span>
                                            </label>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
                <div class="modal-footer">
                    <?php if ($pdf && $content): ?>
                        <button type="submit" name="remove" value="1" formnovalidate class="btn btn-outline-danger me-auto"
                            data-confirm="Remove the published <?= html_escape($label) ?> PDF?">Remove PDF</button>
                    <?php endif; ?>
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><?= !$pdf ? 'Save changes' : ($content ? 'Replace PDF' : 'Publish PDF') ?></button>
                    <?php if ($key === 'contact'): ?>
                        <button type="submit" name="remove" value="1" formnovalidate hidden disabled
                            class="btn btn-outline-danger order-first me-auto" aria-label="Remove contact">
                            <span>Remove<span class="d-none d-sm-inline"> contact</span></span>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </div>
<?php endforeach; ?>
