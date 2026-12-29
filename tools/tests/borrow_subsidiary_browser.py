"""Check optional subsidiary entry through the borrow workflow on a disposable site."""
from dashboard_scope_browser import demo_site, signed_in, sql, insert, expect
from revision_template_browser import dismiss, post


def exercise(browser, base):
    # Keep date-dependent retention reminders out of the borrow form test.
    sql('UPDATE hardcopy_documents SET retention_enabled=0')
    documents = [str(insert('hardcopy_documents', title=title, area_id=1, specific_id=1,
                            location_id=1, holder_id=5, created_by=5, creation_source='direct',
                            creation_reason='Borrow fixture')) for title in ('Loan A', 'Loan B')]
    workflow = insert('workflows', workflow_key='hardcopy_borrow', name='Borrow Hardcopy Documents',
                      request_type='hardcopy_borrow', active=1, created_by=1)
    step = {'key': 'step_1', 'name': 'DCO Review and Approval',
            'approver': {'type': 'role', 'value': 2, 'label': 'Document Control Officer'}}
    insert('workflow_versions', workflow_id=workflow, version_number=1, status='published',
           is_default=1, graph={'steps': [step]}, created_by=1, published_at='2026-11-01 09:00:00')
    page = signed_in(browser, base, 'staff')
    page.set_default_timeout(7000)
    modal = page.locator('#editModal')
    field = modal.locator('#borrowSubsidiary')

    def open_request():
        page.goto(base + 'my-requests')
        page.locator('[data-new-request]').click()
        modal.locator('#requestActionPicker').select_option('hardcopy_borrow')
        expect(field).to_be_visible()
        expect(field).to_have_value('')
        expect(field).to_have_attribute('maxlength', '190')

    open_request()
    modal.locator('#borrowerName').fill('Independent Borrower')
    modal.locator('#borrowHardcopies').select_option(documents, force=True)
    field.fill('New office')
    field.press('Enter')
    expect(field).to_have_value('New office')
    expect(page.locator('#confirmModal')).to_be_hidden()
    field.clear()
    modal.get_by_role('button', name='Save Draft').click()
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertModal')).to_contain_text('Request draft saved')
    dismiss(page)
    assert sql("SELECT JSON_UNQUOTE(JSON_EXTRACT(payload,'$.borrow_subsidiary')) = '' "
               "FROM requests WHERE type='hardcopy_borrow' AND status='draft'") == '1'
    print('PASS manual entry with no suggestions and saving a blank subsidiary')

    insert('subsidiaries', name='Existing office')
    open_request()
    modal.locator('#borrowerName').fill('Example Borrower')
    modal.locator('#borrowReturnSchedule').select_option('duration')
    modal.locator('#borrowDuration').fill('4')
    modal.locator('#borrowHardcopies').select_option(documents, force=True)
    field.fill('Exist')
    field.press('ArrowDown')
    field.press('Enter')
    expect(field).to_have_value('Existing office')
    name = "R&D – O'Brien Office"
    field.fill(name)
    field.press('Enter')
    expect(field).to_have_value(name)
    expect(field).to_have_attribute('aria-expanded', 'false')
    expect(page.locator('#confirmModal')).to_be_hidden()
    modal.get_by_role('button', name='Save Draft').click()
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertModal')).to_contain_text('Request draft saved')
    dismiss(page)
    page.get_by_role('row').filter(has_text='Example Borrower').get_by_role('button', name='Edit', exact=True).click()
    expect(field).to_have_value(name)
    expect(modal.locator('#borrowDuration')).to_have_value('4')
    expect(modal.locator('#borrowHardcopies')).to_have_values(documents)
    print('PASS existing selection, typed override and draft restoration')

    modal.get_by_role('button', name='Submit Request').click()
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertModal')).to_contain_text('Request submitted for approval')
    request_id = sql("SELECT id FROM requests WHERE type='hardcopy_borrow' AND status='submitted'")
    assert request_id.isdigit()
    dco = signed_in(browser, base, 'controller')
    post(dco, base + 'my-tasks/hardcopy-borrow/decide', id=request_id, decision='approved')
    stored = sql(f'SELECT HEX(subsidiary_name) FROM hardcopy_borrows WHERE request_id={request_id}')
    assert bytes.fromhex(stored).decode() == name, stored
    assert sql('SELECT name FROM subsidiaries') == 'Existing office'
    print('PASS approval keeps the typed value without changing External Documents')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        exercise(browser, base)
