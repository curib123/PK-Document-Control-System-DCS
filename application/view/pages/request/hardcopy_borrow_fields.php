<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<input type="hidden" name="type" value="hardcopy_borrow">

<div class="col-md-6">
  <label class="form-label" for="borrowSubject">Request Subject</label>
  <input class="form-control" id="borrowSubject" name="subject" maxlength="255" required autocomplete="off"
    value="External hardcopy borrow request">
</div>
<div class="col-md-6">
  <label class="form-label" for="borrowerName">Borrower Name</label>
  <input class="form-control" id="borrowerName" name="borrower_name" list="borrowerHistory" maxlength="190"
    required autocomplete="off" placeholder="Enter or select an external borrower">
  <datalist id="borrowerHistory">
    <?php foreach ($borrower_history as $borrower): ?>
      <option value="<?= html_escape($borrower['borrower_name']) ?>"></option>
    <?php endforeach; ?>
  </datalist>
</div>
<div class="col-md-6">
  <label class="form-label" for="borrowSubsidiary">Subsidiary <span class="optional-label">(optional)</span></label>
  <select class="form-select" id="borrowSubsidiary" name="borrow_subsidiary" data-searchable autocomplete="off">
    <option value="">No subsidiary selected</option>
    <?php foreach ($borrow_subsidiary_options as $name): ?>
      <option value="<?= html_escape($name) ?>"><?= html_escape($name) ?></option>
    <?php endforeach; ?>
  </select>
</div>
<div class="col-md-6">
  <label class="form-label" for="borrowedOn">Borrow Date</label>
  <input class="form-control" type="date" id="borrowedOn" name="borrowed_on" required
    value="<?= date('Y-m-d') ?>">
</div>
<div class="col-md-6">
  <label class="form-label" for="borrowReturnSchedule">Return Schedule <span class="optional-label">(optional)</span></label>
  <select class="form-select" id="borrowReturnSchedule" name="return_schedule" autocomplete="off">
    <option value="none">No expected return date</option>
    <option value="date">Set an expected return date</option>
    <option value="duration">Set a duration in days</option>
  </select>
</div>
<div class="col-md-6" id="borrowReturnDateField" hidden>
  <label class="form-label" for="borrowDueOn">Expected Return Date</label>
  <input class="form-control" type="date" id="borrowDueOn" name="due_on">
  <div class="form-text">The requester and Document Control Officer receive a reminder on the due date and each day until the return is confirmed.</div>
</div>
<div class="col-md-6" id="borrowReturnDurationField" hidden>
  <label class="form-label" for="borrowDuration">Duration in Days</label>
  <input class="form-control" type="number" id="borrowDuration" name="duration_days" min="1" max="36500"
    inputmode="numeric" placeholder="Enter the number of days">
</div>
<div class="col-12">
  <label class="form-label" for="borrowHardcopies">Hardcopy Documents</label>
  <select class="form-select" id="borrowHardcopies" name="hardcopy_ids[]" data-searchable multiple required
    data-search-placeholder="Search hardcopy documents..." autocomplete="off">
    <?php foreach ($borrow_hardcopy_options as $item): ?>
      <option value="<?= (int) $item['id'] ?>">
        <?= html_escape($item['title'] . (!empty($item['sequence_number']) ? ' · ' . $item['sequence_number'] : '')) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <div class="form-text">Select one or more active hardcopy records available in your document scope.</div>
</div>
<div class="col-12">
  <label class="form-label" for="borrowRemarks">Remarks <span class="optional-label">(optional)</span></label>
  <textarea class="form-control" id="borrowRemarks" name="remarks" rows="2" autocomplete="off"></textarea>
</div>
