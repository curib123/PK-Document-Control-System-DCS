<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<input type="hidden" name="type" value="hardcopy_return">

<div class="col-12">
  <label class="form-label" for="returnHardcopies">Borrowed Hardcopy Documents</label>
  <select class="form-select" id="returnHardcopies" name="borrow_document_ids[]" data-searchable multiple required
    data-search-placeholder="Search borrowed hardcopy documents..." autocomplete="off">
    <?php foreach ($return_borrow_options as $borrow): ?>
      <option value="<?= (int) $borrow['borrow_document_id'] ?>">
        <?= html_escape($borrow['borrower_name'] . ' · ' . $borrow['title'] .
          (!empty($borrow['sequence_number']) ? ' · ' . $borrow['sequence_number'] : '') .
          (!empty($borrow['return_location']) ? ' · return to ' . $borrow['return_location'] : '') .
          ' · borrowed ' . $borrow['borrowed_on'] .
          (!empty($borrow['due_on']) ? ' · due ' . $borrow['due_on'] : '')) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <div class="form-text">Select one or more borrowed hardcopies. The assigned Step 1 approver confirms each selected item is physically back at its recorded location.</div>
</div>
<div class="col-md-6">
  <label class="form-label" for="returnerName">Who Returned the Hardcopy?</label>
  <input class="form-control" id="returnerName" name="returner_name" list="returnerHistory" maxlength="190"
    required autocomplete="off" placeholder="Select a recorded borrower or type a name">
  <datalist id="returnerHistory">
    <?php foreach ($returner_history as $returner): ?>
      <option value="<?= html_escape($returner['borrower_name']) ?>"></option>
    <?php endforeach; ?>
  </datalist>
</div>
<div class="col-md-6">
  <label class="form-label" for="returnSubject">Request Subject</label>
  <input class="form-control" id="returnSubject" name="subject" maxlength="255" required
    value="Confirm physical return of borrowed hardcopy" autocomplete="off">
</div>
<div class="col-md-6">
  <label class="form-label" for="returnRemarks">Remarks <span class="optional-label">(optional)</span></label>
  <input class="form-control" id="returnRemarks" name="remarks" maxlength="1000" autocomplete="off">
</div>
