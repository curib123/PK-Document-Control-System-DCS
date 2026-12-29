<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$domain = $selected_domain;
$ownerQuery = $table['owner'] ? '&owner=' . (int) $table['owner'] : '';
$isHardcopy = $domain === 'hardcopy';
$bulkTitle = $isHardcopy ? 'Assign by Location' : 'Assign by Category';
?>

<section class="document-assignments-page" aria-label="Document assignments">

  <div class="assignments-heading">
    <nav class="tab-bar assignments-tabs" aria-label="Assignment document type">
      <?php foreach (['hardcopy' => 'Hardcopy / Places', 'softcopy' => 'Softcopy / Categories'] as $key => $label): ?>
        <a class="tab-link <?= $domain === $key ? 'active' : '' ?>"
          href="<?= html_escape(site_url('admin/document-assignments') . '?domain=' . $key . $ownerQuery) ?>" <?= $domain === $key ? 'aria-current="page"' : '' ?>>
          <?= html_escape($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </div>

  <div class="assignments-register">
    <?php
    $dt_path = 'admin/document-assignments';
    $dt_extra_params = ['domain' => $domain, 'folder' => $folder_value, 'layout' => $table['layout']];
    $dt_columns = ['title' => 'Document', 'assignee' => 'Assigned To', 'assigned_date' => 'Updated'];
    $dt_show_actions = FALSE;
    $dt_rows = [];
    foreach ($assignment_rows as $item) {
      $dt_rows[] = [
        'id' => $item['document_id'],
        'cells' => $item
      ];
    }
    $dt_q = $table['q'];
    $dt_filter = '';
    $dt_page = $table['page'];
    $dt_limit = $table['limit'];
    $dt_total = $total;
    $dt_sort = $table['sort'];
    $dt_dir = strtolower($table['dir']);
    $dt_sortable = array_keys($dt_columns);
    $dt_filters = ['owner' => ['' => 'All Assigned Users'] + $assignment_owners];
    $dt_filter_values = ['owner' => $table['owner']];
    $dt_badges = [];
    $dt_toolbar_view = 'pages/administration/assignment_actions';
    $dt_toolbar_data = ['owner' => $table['owner'], 'bulkTitle' => $bulkTitle];
    $this->load->view('reusable_components/reusable_datatable', compact(
      'dt_path',
      'dt_extra_params',
      'dt_columns',
      'dt_show_actions',
      'dt_rows',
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
      'dt_toolbar_view',
      'dt_toolbar_data'
    ));
    ?>
  </div>
</section>

<div class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false" id="assignmentModal" tabindex="-1"
  aria-labelledby="assignmentModalTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="assignmentForm" method="post" action="<?= site_url('admin/document-assignments/save') ?>"
        data-confirm="Assign this document to the selected user?" autocomplete="off">
        <div class="modal-header">
          <h2 class="modal-title fs-6" id="assignmentModalTitle">Assign Document</h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <input type="hidden" name="document_domain" value="<?= html_escape($domain) ?>">
            <input type="hidden" name="folder" value="<?= html_escape($folder_value) ?>">
            <div class="col-md-6" data-document-domain="<?= html_escape($domain) ?>">
              <label class="form-label" for="<?= $domain === 'hardcopy' ? 'assignmentHardcopy' : 'assignmentSoftcopy' ?>"><?= ucfirst($domain) ?> Document</label>
              <select class="form-select" id="<?= $domain === 'hardcopy' ? 'assignmentHardcopy' : 'assignmentSoftcopy' ?>"
                name="<?= $domain ?>_id" data-searchable required autocomplete="off">
                <option value="">Choose <?= $domain ?> from this folder</option>
                <?php foreach ($domain === 'hardcopy' ? $hardcopy_options : $softcopy_options as $doc): ?>
                  <option value="<?= (int) $doc['id'] ?>"><?= html_escape(($domain === 'softcopy' ? $doc['document_number'] . ' · ' : '') . $doc['title']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="assignmentUser">Assigned User</label>
              <select class="form-select" id="assignmentUser" name="recipient_id" data-searchable required autocomplete="off">
                <option value="">Choose an active user</option>
                <?php foreach ($users_list as $person): ?>
                  <option value="<?= (int) $person['id'] ?>"><?= html_escape($person['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <p class="form-text mb-0">Use the register search to narrow the list of documents.</p>
            </div>
          </div>
        </div>
        <input type="hidden" name="return_query" value="">
        <input type="hidden" name="confirmed" value="no">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        <div class="modal-footer">
          <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-primary" type="submit">Save Assignment</button>
        </div>
      </form>
    </div>
  </div>
</div>

<?php
$scope = $isHardcopy ? 'location' : 'category';
?>
<div class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false" id="bulkAssignmentModal"
  tabindex="-1" aria-labelledby="bulkAssignmentTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg">
    <div class="modal-content">
      <form id="bulkAssignmentForm" method="post" action="<?= site_url('admin/document-assignments/' . $scope) ?>"
        data-confirm="<?= $isHardcopy
          ? 'Assign all active hardcopies at this location to the selected user?'
          : 'Assign all active softcopies in this category and its subcategories to the selected user?' ?>"
        autocomplete="off">
        <div class="modal-header">
          <h2 class="modal-title fs-6" id="bulkAssignmentTitle"><?= $bulkTitle ?></h2>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="row g-3">
            <div class="col-md-6">
              <?php if ($isHardcopy): ?>
                <label class="form-label" for="locationAssignmentPlace">Location</label>
                <select class="form-select" id="locationAssignmentPlace" name="location_id" data-searchable required>
                  <option value="">Choose a location</option>
                  <?php foreach ($location_options as $place): ?>
                    <option value="<?= (int) $place['id'] ?>"><?= html_escape($place['name']) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php else: ?>
                <label class="form-label" for="categoryAssignmentCategory">Category / Subcategory</label>
                <select class="form-select" id="categoryAssignmentCategory" name="category_id" data-searchable required>
                  <option value="">Choose a category or subcategory</option>
                  <?php foreach ($category_options['nodes'] as $key => $category):
                    $chain = [$category['name']];
                    $parent = $category['parent'];
                    while ($parent !== '' && isset($category_options['nodes'][$parent])) {
                      array_unshift($chain, $category_options['nodes'][$parent]['name']);
                      $parent = $category_options['nodes'][$parent]['parent'];
                    }
                    $categoryId = (int) substr($key, 9); ?>
                    <option value="<?= $categoryId ?>" <?= $folder_value === $key ? 'selected' : '' ?>><?= html_escape(implode(' / ', $chain)) ?></option>
                  <?php endforeach; ?>
                </select>
              <?php endif; ?>
            </div>
            <div class="col-md-6">
              <label class="form-label" for="bulkAssignmentUser">Assigned User</label>
              <select class="form-select" id="bulkAssignmentUser" name="recipient_id" data-searchable required>
                <option value="">Choose an active user</option>
                <?php foreach ($users_list as $person): ?>
                  <option value="<?= (int) $person['id'] ?>"><?= html_escape($person['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-12">
              <p class="form-text mb-0"><?= $isHardcopy
                ? 'This assigns every active hardcopy at the selected location, including documents outside the current search.'
                : 'This assigns every active softcopy in the selected category and its subcategories, including documents outside the current search.' ?></p>
            </div>
          </div>
        </div>
        <input type="hidden" name="confirmed" value="no">
        <input type="hidden" name="<?= $this->security->get_csrf_token_name() ?>" value="<?= $this->security->get_csrf_hash() ?>">
        <div class="modal-footer">
          <button class="btn btn-light" type="button" data-bs-dismiss="modal">Cancel</button>
          <button class="btn btn-primary" type="submit">Assign All</button>
        </div>
      </form>
    </div>
  </div>
</div>
