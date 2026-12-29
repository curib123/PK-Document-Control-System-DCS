<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$recipient = html_escape(json_encode(['recipient_id' => (int) $owner]));
?>
<div class="assignment-actions">
  <button type="button" class="btn btn-outline-primary js-edit" id="newBulkAssignment"
    data-bs-toggle="modal" data-bs-target="#bulkAssignmentModal" data-target="#bulkAssignmentForm"
    data-record="<?= $recipient ?>" data-title="<?= $bulkTitle ?>">
    <i class="fa-solid fa-layer-group me-1" aria-hidden="true"></i>Assign All
  </button>
  <button type="button" class="btn btn-primary js-edit" id="newAssignment"
    data-bs-toggle="modal" data-bs-target="#assignmentModal" data-target="#assignmentForm"
    data-record="<?= $recipient ?>" data-title="Assign Document">
    <i class="fa-solid fa-plus me-1" aria-hidden="true"></i>Assign Document
  </button>
</div>
