<?php defined('BASEPATH') OR exit('No direct script access allowed'); ?>
<input type="hidden" name="type" value="hardcopy_return">

<div class="col-12">
  <label class="form-label" for="returnBorrowId">Active External Borrow</label>
  <select class="form-select" id="returnBorrowId" name="borrow_id" data-searchable required autocomplete="off">
    <option value="">Select an active borrow</option>
    <?php foreach ($return_borrow_options as $borrow): ?>
      <option value="<?= (int) $borrow['id'] ?>">
        <?= html_escape($borrow['borrower_name'] . ' · ' . $borrow['documents'] . ' · borrowed ' . $borrow['borrowed_on'] .
          (!empty($borrow['due_on']) ? ' · due ' . $borrow['due_on'] : '')) ?>
      </option>
    <?php endforeach; ?>
  </select>
  <div class="form-text">The assigned Step 1 approver confirms that every listed hardcopy is physically back at its recorded location.</div>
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
