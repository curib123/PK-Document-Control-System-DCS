<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require_once APPPATH . 'services/request/request_policy.php';
$canEdit = isset($permissions['*']) || !empty($permissions['workflows']['edit']);
$esc = static fn($value) => html_escape((string) $value);
$typeLabel = static fn($type) => $type === Request_policy::REVISION_TEMPLATE
  ? Request_policy::REVISION_TEMPLATE_LABEL : ucwords(str_replace('_', ' ', $type));
$dt_columns = ['name' => 'Workflow', 'type' => 'Request type', 'current' => 'Published route', 'publication' => 'Status'];
$dt_search_label = 'Search workflows or request types';
$stepCount = static fn($version) => count(json_decode($version['graph'], TRUE)['steps'] ?? []);
$dt_rows = [];
foreach ($rows as $workflow) {
  $published = NULL;
  $draft = NULL;
  foreach ($workflow['versions'] ?? [] as $version) {
    if ($version['status'] === 'draft')
      $draft = $version;
    if ($version['status'] === 'published' && (int) $version['is_default'] === 1)
      $published = $version;
  }
  $current = $published ? 'Version ' . $published['version_number'] : 'Not published';
  $count = $published ? $stepCount($published) : 0;
  $status = $published ? 'Published' : (empty($workflow['versions']) ? 'Needs setup' : 'Inactive');
  $dt_rows[] = [
    'id' => $workflow['id'],
    'cells' => [
      'name' => $workflow['name'],
      'type' => $typeLabel($workflow['request_type']),
      'current' => $published ? $current . ' · ' . $count . ($count === 1 ? ' step' : ' steps') : $current,
      'publication' => $draft ? 'Draft in progress' : $status
    ],
    'display' => [
      'Workflow' => $workflow['name'],
      'Request Type' => $typeLabel($workflow['request_type']),
      'Status' => $workflow['active'] ? 'Active' : 'Inactive',
      'Published Default' => $current,
      'Published Steps' => $count,
      'Draft' => $draft ? 'Version ' . $draft['version_number'] : 'None',
      'Draft Steps' => $draft ? $stepCount($draft) : '—'
    ],
    'buttons' => [['type' => 'view'], ['type' => 'steps']]
  ];
}
$dt_path = 'admin/workflows';
$dt_q = $table['q'];
$dt_filter = $table['status'];
$dt_page = $table['page'];
$dt_limit = $table['limit'];
$dt_total = $total;
$dt_sort = $table['sort'];
$dt_dir = strtolower($table['dir']);
$dt_sortable = ['name', 'type'];
$dt_filters = [
  'status' => ['' => 'All workflows', '1' => 'Active', '0' => 'Inactive'],
  'publication' => ['' => 'All versions', 'draft' => 'With draft', 'published' => 'Published']
];
$dt_filter_values = ['status' => $dt_filter, 'publication' => $table['publication']];
$dt_badges = ['publication'];
$dt_create = '';
?>
<section class="workflow-register" aria-labelledby="workflow-heading">
<header>
  <h1 id="workflow-heading"><i class="fa-solid fa-code-branch" aria-hidden="true"></i> Workflow Builder</h1>
  <p><?= $canEdit ? 'Use Step Actions to review the approval order, edit a draft or publish a new version.' :
      'Use Step Actions to review approvers and compare workflow versions.' ?></p>
</header>
<?php $this->load->view('reusable_components/reusable_datatable', compact(
  'dt_path',
  'dt_search_label',
  'dt_q',
  'dt_filter',
  'dt_page',
  'dt_limit',
  'dt_total',
  'dt_sort',
  'dt_dir',
  'dt_sortable',
  'dt_filters',
  'dt_filter_values',
  'dt_badges',
  'dt_create',
  'dt_columns',
  'dt_rows'
)); ?>
</section>

<div data-table-dialogs>
<?php foreach ($workflow_editors as $workflow): ?>
  <?php
  $versions = $workflow['versions'] ?? [];
  $draft = NULL;
  $published = NULL;
  foreach ($versions as $v) {
    if ($v['status'] === 'draft') {
      $draft = $v;
    } elseif ($v['is_default']) {
      $published = $v;
    }
  }
  $selectedVersionId = (int) ($draft['id'] ?? $published['id'] ?? $versions[0]['id'] ?? 0);
  $requestType = $typeLabel($workflow['request_type']);
  ?>
  <div class="modal fade workflow-steps-modal" data-bs-backdrop="static" data-bs-keyboard="false"
    id="workflowStepsModal-<?= (int) $workflow['id'] ?>" data-workflow-id="<?= (int) $workflow['id'] ?>" tabindex="-1"
    aria-hidden="true" aria-labelledby="workflowTitle-<?= (int) $workflow['id'] ?>">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
      <div class="modal-content">
        <div class="modal-header">
          <div class="workflow-modal-heading">
            <span class="workflow-modal-icon" aria-hidden="true"></span>
            <div>
              <p class="workflow-modal-eyebrow"><?= $esc($requestType === $workflow['name'] ? 'Approval workflow' : $requestType) ?></p>
              <h2 class="modal-title" id="workflowTitle-<?= (int) $workflow['id'] ?>"><?= $esc($workflow['name']) ?>
              </h2>
            </div>
          </div>
          <?php if ($versions): ?>
            <div class="workflow-version-picker">
              <label class="form-label" for="workflowVersion-<?= (int) $workflow['id'] ?>">Workflow Version</label>
              <select class="form-select" id="workflowVersion-<?= (int) $workflow['id'] ?>" data-workflow-version autocomplete="off">
                <?php foreach ($versions as $v): ?>
                  <option value="<?= (int) $v['id'] ?>" <?= (int) $v['id'] === $selectedVersionId ? 'selected' : '' ?>>Version
                    <?= (int) $v['version_number'] ?> ·
                    <?= $v['is_default'] ? 'Published default' : $esc(ucfirst($v['status'])) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <?php if (!$versions): ?>
          <div class="modal-body empty-state">
            <strong>No workflow versions yet</strong>
            <span class="empty-hint"><?= $canEdit ? 'Start a draft to set the approval order.' : 'No approval steps have been configured.' ?></span>
          </div>
        <?php endif; ?>
          <?php foreach ($versions as $version):
            $graph = json_decode($version['graph'], TRUE);
            $steps = is_array($graph['steps'] ?? NULL) ? $graph['steps'] : [];
            $isDraft = $version['status'] === 'draft';
            $editable = $isDraft && $canEdit;
            $graphHash = hash('sha256', (string) $version['graph']);
            ?>
            <div data-workflow-version-panel="<?= (int) $version['id'] ?>" data-draft="<?= $isDraft ? 'yes' : 'no' ?>"
              <?= (int) $version['id'] !== $selectedVersionId ? 'hidden' : '' ?>>
              <div class="modal-body">
              <div class="workflow-route-heading">
                <h3>Approval steps <span><?= count($steps) ?><?= $editable ? ' / 30' : '' ?></span></h3>
                <?php if (!$editable): ?>
                  <span><i class="fa-solid fa-lock" aria-hidden="true"></i> Read only</span>
                <?php elseif (count($steps) === 30): ?>
                  <span>Step limit reached</span>
                <?php endif; ?>
              </div>
              <?php if ($workflow['request_type'] === Request_policy::REVISION_TEMPLATE): ?>
                <p class="workflow-note">The Document Control Officer role must come last and upload an editable template to approve.</p>
              <?php endif; ?>
              <?php if (!$steps): ?>
                <div class="empty-state"><strong>No approval steps defined.</strong>
                  <span
                    class="empty-hint"><?= $editable ? 'Add an approval step before publishing.' : 'This version has no route.' ?></span>
                </div>
              <?php else: ?>
                <ol class="workflow-step-list" aria-label="Approval Process Timeline">
                  <?php foreach ($steps as $i => $step):
                    $approver = $step['approver'] ?? [];
                    $type = $approver['type'] ?? '';
                    $record = [
                      'workflow_version_id' => $version['id'],
                      'step_key' => $step['key'] ?? '',
                      'name' => $step['name'] ?? '',
                      'approver_type' => $type,
                      'workflow_id' => $workflow['id'],
                      'approver_user_id' => $type === 'user' ? ($approver['value'] ?? '') : '',
                      'approver_role_id' => $type === 'role' ? ($approver['value'] ?? '') : '',
                      'graph_hash' => $graphHash
                    ];
                    ?>
                    <li class="workflow-step-row">
                      <div class="workflow-step-content">
                        <strong class="workflow-step-name d-block"><?= $esc($step['name'] ?? 'Unnamed Step') ?></strong>
                        <span class="workflow-step-assignee">
                          <i class="fa-solid <?= $type === 'role' ? 'fa-users' : 'fa-user' ?>" aria-hidden="true"></i>
                          <?php if (in_array($type, ['role', 'user'], TRUE)): ?>
                            <span><?= $type === 'role' ? 'Role' : 'User' ?> · <?= $esc($approver['label'] ?? 'Unassigned') ?></span>
                          <?php else: ?>
                            <span><?= $type === 'requester_leader' ? "Requester's leader" : 'Requester account' ?></span>
                          <?php endif; ?>
                        </span>
                      </div>
                      <?php if ($editable): ?>
                        <div class="workflow-step-actions" role="group" aria-label="Step <?= $i + 1 ?>, <?= $esc($step['name']) ?>">
                          <button type="button" class="btn btn-sm btn-outline-primary js-workflow-step"
                            data-step-record="<?= $esc(json_encode($record, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                            <i class="fa-solid fa-pen" aria-hidden="true"></i> Edit
                          </button>
                          <?php foreach (['up' => 'fa-arrow-up', 'down' => 'fa-arrow-down'] as $direction => $icon): ?>
                            <form method="post" action="<?= site_url('admin/workflows/step/move') ?>"
                              data-confirm="Move “<?= $esc($step['name']) ?>” <?= $direction ?> one step?" autocomplete="off">
                              <input type="hidden" name="id" value="<?= (int) $version['id'] ?>">
                              <input type="hidden" name="workflow_id" value="<?= (int) $workflow['id'] ?>">
                              <input type="hidden" name="step_key" value="<?= $esc($step['key']) ?>">
                              <input type="hidden" name="direction" value="<?= $direction ?>">
                              <input type="hidden" name="return_query">
                              <input type="hidden" name="graph_hash" value="<?= $graphHash ?>">
                              <input type="hidden" name="confirmed" value="no">
                              <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
                                value="<?= $this->security->get_csrf_hash() ?>">
                              <button class="btn btn-sm btn-light" type="submit" aria-label="Move step <?= $direction ?>"
                                title="Move step <?= $direction ?>"
                                <?= ($direction === 'up' && $i === 0) || ($direction === 'down' && $i === count($steps) - 1) ? 'disabled' : '' ?>><i
                                  class="fa-solid <?= $icon ?>" aria-hidden="true"></i></button>
                            </form>
                          <?php endforeach; ?>
                          <form method="post" action="<?= site_url('admin/workflows/step/remove') ?>"
                            data-confirm="Remove “<?= $esc($step['name']) ?>” from this draft?" autocomplete="off">
                            <input type="hidden" name="return_query">
                            <input type="hidden" name="id" value="<?= (int) $version['id'] ?>">
                            <input type="hidden" name="workflow_id" value="<?= (int) $workflow['id'] ?>">
                            <input type="hidden" name="step_key" value="<?= $esc($step['key']) ?>">
                            <input type="hidden" name="graph_hash" value="<?= $graphHash ?>">
                            <input type="hidden" name="confirmed" value="no">
                            <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
                              value="<?= $this->security->get_csrf_hash() ?>">
                            <button class="btn btn-sm btn-outline-danger" type="submit" aria-label="Remove step"><i
                                class="fa-solid fa-trash-can" aria-hidden="true"></i> Remove</button>
                          </form>
                        </div>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ol>
              <?php endif; ?>
              <?php if ($isDraft && $canEdit && in_array($workflow['request_type'], [
                'softcopy_create', 'softcopy_revise', 'external_create', 'external_revise'
              ], TRUE)): ?>
                <form method="post" action="<?= site_url('admin/workflows/document-lock-approver') ?>"
                  data-confirm="Save the designated document-locking approver?" autocomplete="off"
                  class="border rounded p-3 mb-3">
                  <input type="hidden" name="return_query">
                  <input type="hidden" name="workflow_version_id" value="<?= (int) $version['id'] ?>">
                  <input type="hidden" name="workflow_id" value="<?= (int) $workflow['id'] ?>">
                  <input type="hidden" name="graph_hash" value="<?= $graphHash ?>">
                  <input type="hidden" name="confirmed" value="no">
                  <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
                    value="<?= $this->security->get_csrf_hash() ?>">
                  <label class="form-label" for="documentLockStep-<?= (int) $version['id'] ?>">
                    Document-locking approver
                  </label>
                  <div class="d-flex gap-2 flex-wrap">
                    <select class="form-select" id="documentLockStep-<?= (int) $version['id'] ?>"
                      name="document_lock_step_key" autocomplete="off" style="max-width: 32rem">
                      <option value="">No locking approver selected</option>
                      <?php foreach ($steps as $step): ?>
                        <option value="<?= $esc($step['key']) ?>"
                          <?= ($graph['document_lock_step_key'] ?? NULL) === $step['key'] ? 'selected' : '' ?>>
                          <?= $esc($step['name']) ?> — <?= $esc($step['approver']['label'] ?? 'Configured approver') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <button class="btn btn-outline-primary" type="submit">Save Approver</button>
                  </div>
                  <small class="form-text d-block mt-2">
                    Only this step’s approval locks eligible Excel, PDF, or Word attachments. Later workflow steps continue normally.
                  </small>
                  <?php if (in_array($workflow['request_type'], ['softcopy_create', 'softcopy_revise'], TRUE)): ?>
                    <label class="form-label mt-3" for="finalizeStep-<?= (int) $version['id'] ?>">
                      Final-file approver (uploads the final controlled file)
                    </label>
                    <select class="form-select" id="finalizeStep-<?= (int) $version['id'] ?>"
                      name="finalize_step_key" autocomplete="off" style="max-width: 32rem">
                      <option value="">No final-file step selected</option>
                      <?php foreach ($steps as $step): ?>
                        <option value="<?= $esc($step['key']) ?>"
                          <?= ($graph['finalize_step_key'] ?? NULL) === $step['key'] ? 'selected' : '' ?>>
                          <?= $esc($step['name']) ?> — <?= $esc($step['approver']['label'] ?? 'Configured approver') ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <small class="form-text d-block mt-2">
                      This approver must upload their edited file to approve. It becomes the final controlled document; the requester’s locked file is kept as history. Must come after the locking step.
                    </small>
                  <?php endif; ?>
                </form>
              <?php elseif (!$isDraft && in_array($workflow['request_type'], [
                'softcopy_create', 'softcopy_revise', 'external_create', 'external_revise'
              ], TRUE) && !empty($graph['document_lock_step_key'])): ?>
                <p class="small text-secondary">Document-locking approver:
                  <?php foreach ($steps as $step)
                    if ($step['key'] === $graph['document_lock_step_key']) {
                      echo $esc($step['name']) . ' — ' . $esc($step['approver']['label'] ?? 'Configured approver');
                      break;
                    } ?>
                </p>
                <?php if (!empty($graph['finalize_step_key'])): foreach ($steps as $step)
                  if ($step['key'] === $graph['finalize_step_key']) { ?>
                    <p class="small text-secondary">Final-file approver:
                      <?= $esc($step['name']) ?> — <?= $esc($step['approver']['label'] ?? 'Configured approver') ?></p>
                  <?php break; } endif; ?>
              <?php endif; ?>
              </div>
              <?php if ($editable): ?>
                <div class="workflow-version-actions">
                  <button type="button" class="btn btn-outline-primary js-workflow-step"
                    <?= count($steps) >= 30 ? 'disabled' : '' ?>
                    data-step-record="<?= $esc(json_encode(['workflow_version_id' => $version['id'], 'workflow_id' => $workflow['id'], 'graph_hash' => $graphHash], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)) ?>">
                    <i class="fa-solid fa-plus" aria-hidden="true"></i>Add Approval Step
                  </button>
                  <form method="post" action="<?= site_url('admin/workflows/publish') ?>"
                    data-confirm="Publish version <?= (int) $version['version_number'] ?> for future <?= $esc($requestType) ?> requests? Existing requests keep their original steps." autocomplete="off">
                    <input type="hidden" name="return_query">
                    <input type="hidden" name="id" value="<?= (int) $version['id'] ?>">
                    <input type="hidden" name="workflow_id" value="<?= (int) $workflow['id'] ?>">
                    <input type="hidden" name="graph_hash" value="<?= $graphHash ?>">
                    <input type="hidden" name="confirmed" value="no">
                    <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
                      value="<?= $this->security->get_csrf_hash() ?>">
                    <button class="btn btn-primary" type="submit" <?= !$steps ? 'disabled' : '' ?>>
                      <i class="fa-solid fa-check-double" aria-hidden="true"></i>Validate &amp; Publish
                    </button>
                  </form>
                </div>
              <?php elseif ($canEdit && $draft): ?>
                <div class="workflow-version-actions">
                  <button class="btn btn-light" type="button" data-bs-dismiss="modal">Close</button>
                  <button type="button" class="btn btn-primary" data-open-draft="<?= (int) $draft['id'] ?>">
                    Return to Draft
                  </button>
                </div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php if (!$draft || !$canEdit): ?>
          <div class="workflow-version-actions">
            <button class="btn btn-light" type="button" data-bs-dismiss="modal">Close</button>
            <?php if ($canEdit): ?>
              <form method="post" action="<?= site_url('admin/workflows/clone') ?>"
                data-confirm="<?= $versions ? 'Create an editable copy of the latest version (version ' . (int) $versions[0]['version_number'] . ')?' : 'Create the first draft for this workflow?' ?>" autocomplete="off">
                <input type="hidden" name="id" value="<?= (int) $workflow['id'] ?>">
                <input type="hidden" name="return_query">
                <input type="hidden" name="workflow_id" value="<?= (int) $workflow['id'] ?>">
                <input type="hidden" name="confirmed" value="no">
                <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
                  value="<?= $this->security->get_csrf_hash() ?>">
                <button type="submit" class="btn btn-primary"><i
                    class="fa-solid fa-code-branch" aria-hidden="true"></i><?= $versions ? 'Create Next Draft' : 'Start First Draft' ?></button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
<?php endforeach; ?>
</div>

<?php if ($canEdit): ?>
  <div class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false" id="stepModal" tabindex="-1"
    aria-labelledby="stepTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <form id="stepForm" action="<?= site_url('admin/workflows/step/save') ?>" method="post"
          data-confirm="Save this approval step?" autocomplete="off">
          <div class="modal-header">
            <h2 id="stepTitle" class="modal-title h6">Approval Step</h2>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
          </div>
          <div class="modal-body">
            <input type="hidden" name="workflow_version_id" value="">
            <input type="hidden" name="return_query">
            <input type="hidden" name="workflow_id" value="">
            <input type="hidden" name="step_key" value="">
            <input type="hidden" name="graph_hash" value="">
            <div class="mb-3"><label for="stepName" class="form-label">Approval Step Name</label>
              <input class="form-control" id="stepName" name="name" maxlength="120" placeholder="e.g. Supervisor Review"
                required autocomplete="off">
            </div>
            <div class="mb-3"><label class="form-label" for="stepApproverType">Approver Type</label>
              <select class="form-select" id="stepApproverType" name="approver_type" required autocomplete="off">
                <option value="role">Any active member of role</option>
                <option value="user">Specific user</option>
                <option value="requester_leader">Requester's leader</option>
                <option value="requester">Requester account</option>
              </select>
            </div>
            <div class="mb-3" id="stepRoleField"><label class="form-label" for="stepRole">Approver Role</label>
              <select class="form-select" id="stepRole" name="approver_role_id" data-searchable autocomplete="off">
                <option value="">Select role</option>
                <?php foreach ($roles as $role): ?>
                  <option value="<?= (int) $role['id'] ?>"><?= $esc($role['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="mb-3" id="stepUserField" hidden><label class="form-label" for="stepUser">Specific Approver</label>
              <select class="form-select" id="stepUser" name="approver_user_id" data-searchable disabled autocomplete="off">
                <option value="">Select user</option>
                <?php foreach ($users as $account): ?>
                  <option value="<?= (int) $account['id'] ?>"><?= $esc($account['name']) ?></option><?php endforeach; ?>
              </select>
            </div>
            <p class="small text-secondary mb-0">Requester and requester's leader are resolved when the request is
              submitted.</p>
          </div>
          <input type="hidden" name="confirmed" value="no">
          <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>"
            value="<?= $this->security->get_csrf_hash() ?>">
          <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
            <button type="submit" class="btn btn-primary">Save Step</button>
          </div>
        </form>
      </div>
    </div>
  </div>
<?php endif; ?>
