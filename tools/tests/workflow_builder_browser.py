"""Exercise workflow editing in a disposable site with synthetic approvers."""
import json

from playwright.sync_api import expect

from dashboard_scope_browser import demo_site, insert, signed_in, sql


def confirm_save(page):
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertMessage')).to_contain_text('Changes saved.')
    page.locator('#appAlertModal .btn-primary').click()
    expect(page.locator('#appAlertModal')).to_be_hidden()


def draft_graph():
    return json.loads(sql("SELECT graph FROM workflow_versions WHERE workflow_id=1 AND status='draft'"))


def check_workflow_actions(page):
    expect(page.locator('#viewModal, #actionModal')).to_have_count(0)
    expect(page.locator('script[src*="document-view.js"], script[src*="row-actions.js"]')).to_have_count(0)
    register = page.locator('.workflow-register')
    expect(register.locator('.js-view, [data-row-view], .table-cell-view, [data-bs-target="#viewModal"]')).to_have_count(0)
    rows = register.locator('tr[data-record-id]')
    expect(rows.first).to_be_visible()
    assert rows.evaluate_all("""rows => rows.every(row => {
        const actions = row.querySelectorAll('.table-actions button, .table-actions a');
        return actions.length === 1 &&
            actions[0].dataset.bsTarget === '#workflowStepsModal-' + row.dataset.recordId;
    })""")


def check_layout(page, editor):
    for width, height in [(320, 570), (390, 780), (768, 1024), (740, 360), (1366, 768)]:
        page.set_viewport_size(dict(width=width, height=height))
        body = editor.locator('.modal-body:visible')
        assert body.evaluate('e => e.scrollWidth <= e.clientWidth && e.clientHeight > 80')
        footer = editor.locator('.workflow-version-actions:visible')
        expect(footer).to_be_in_viewport(ratio=1)
        assert footer.evaluate('e => e.scrollWidth <= e.clientWidth')
        assert editor.locator('.modal-content').evaluate('e => e.scrollHeight <= e.clientHeight + 1')
        body.evaluate('e => e.scrollTop = e.scrollHeight')
        expect(footer).to_be_in_viewport(ratio=1)
        body.evaluate('e => e.scrollTop = 0')


def check_limits(browser, page, base):
    workflow_id = insert('workflows', workflow_key='first_draft', request_type='hardcopy_update',
                         name='New workflow', active=0, created_by=1)
    url = base + f'admin/workflows?q=New+workflow&workflow={workflow_id}'
    page.goto(url)
    editor = page.locator(f'#workflowStepsModal-{workflow_id}')
    expect(editor.locator('[data-workflow-version]')).to_have_count(0)
    editor.get_by_role('button', name='Start First Draft').click()
    confirm_save(page)
    expect(editor.get_by_role('button', name='Validate & Publish')).to_be_disabled()
    expect(editor.get_by_role('button', name='Add Approval Step')).to_be_enabled()
    steps = [dict(name='A' * 118 + str(i), key=f'step_{i}', approver={'type': 'requester'}) for i in range(1, 31)]
    sql(f"UPDATE workflow_versions SET graph='{json.dumps({'steps': steps})}' WHERE workflow_id={workflow_id}")
    page.goto(url)
    expect(editor.locator('.workflow-step-row')).to_have_count(30)
    expect(editor.get_by_role('button', name='Add Approval Step')).to_be_disabled()
    expect(editor.locator('.workflow-step-row').first.get_by_label('Move step up')).to_be_disabled()
    expect(editor.locator('.workflow-step-row').last.get_by_label('Move step down')).to_be_disabled()
    check_layout(page, editor)
    page.set_viewport_size(dict(width=390, height=780))
    rows = editor.locator('.workflow-step-row')
    rows.last.get_by_label('Move step up').click()
    confirm_save(page)
    moved = rows.nth(28)
    expect(moved).to_contain_text(steps[-1]['name'])
    expect(moved.locator('.js-workflow-step')).to_be_focused()
    expect(moved).to_be_in_viewport(ratio=1)
    moved.get_by_label('Remove step').click()
    page.locator('#confirmModal').get_by_role('button', name='Cancel').click()
    expect(moved.get_by_label('Remove step')).to_be_focused()
    moved.get_by_label('Remove step').click()
    confirm_save(page)
    expect(rows).to_have_count(29)
    expect(rows.last).to_contain_text(steps[-2]['name'])
    expect(rows.last.locator('.js-workflow-step')).to_be_focused()
    expect(editor.get_by_role('button', name='Add Approval Step')).to_be_enabled()
    print('PASS reorder and remove near the end of a long route without losing position')
    sql("""DELETE rp FROM role_permissions rp JOIN permissions p ON p.id=rp.permission_id
           WHERE rp.role_id=5 AND p.module_key='workflows';
           INSERT INTO role_permissions(role_id,permission_id)
           SELECT 5,id FROM permissions WHERE module_key='workflows' AND action_key='view'""")
    staff = signed_in(browser, base, 'staff')
    staff.goto(url)
    expect(staff.locator('.workflow-steps-modal.show')).to_contain_text('Read only')
    check_workflow_actions(staff)
    expect(staff.locator('.workflow-steps-modal form, #stepForm')).to_have_count(0)
    print('PASS first draft, empty and 30-step limits, long names, scrolling and view-only controls')


def exercise(page, base):
    # Different request types can share the same display name.
    sql("UPDATE workflows SET name='Softcopy Request' WHERE request_type IN ('softcopy_create','softcopy_revise')")
    page.goto(base + 'admin/workflows')
    expect(page.get_by_role('heading', name='Workflow Builder')).to_be_visible()
    expect(page.locator('.workflow-register')).to_have_accessible_name('Workflow Builder')
    check_workflow_actions(page)
    page.locator('.workflow-register td[data-column=name]').first.click()
    expect(page.locator('.modal.show')).to_have_count(0)
    for width in (320, 390, 768, 1024, 1366):
        page.set_viewport_size({'width': width, 'height': 768})
        assert page.locator('.table-responsive').evaluate('e => e.scrollWidth <= e.clientWidth')
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        assert page.locator('.record-action-manage').evaluate_all("""buttons => buttons.every(button => {
            const box = button.getBoundingClientRect();
            return box.width && box.left >= 0 && box.right <= innerWidth;
        })""")
    print('PASS workflow actions fit phone, tablet and desktop widths')
    trigger = page.locator('[data-bs-target="#workflowStepsModal-1"]')
    editor = page.locator('#workflowStepsModal-1')
    expect(trigger).to_have_count(0)
    page.get_by_role('link', name='Next page').click()
    trigger.click()
    expect(editor.locator('.modal-title')).to_have_text('Softcopy Request')
    expect(editor.locator('[data-bs-dismiss="modal"]')).to_have_count(1)
    expect(editor.locator('.modal-header .btn-close')).to_be_visible()
    page.go_back()
    expect(page.get_by_role('link', name='Next page')).to_be_visible()
    expect(page.locator('.modal-backdrop, .modal.show')).to_have_count(0)
    assert page.evaluate("getComputedStyle(document.body).overflowY !== 'hidden'")
    page.go_forward()
    trigger.click()
    expect(editor).to_be_visible()
    print('PASS browser Back releases the scroll lock and Forward restores the workflow list')
    editor.locator('[action$="/clone"] button').click()
    confirm_save(page)
    expect(editor).to_be_visible()
    assert 'page=2' in page.url and 'workflow=' not in page.url
    expect(editor.locator('[data-bs-dismiss="modal"]')).to_have_count(1)
    editor.locator('.btn-close').click()
    page.get_by_role('link', name='Previous page').click()
    expect(editor).to_have_count(0)
    search = page.locator('#tableFilter [name=q]')
    search.fill('Softcopy Create')
    trigger.click()
    expect(page.locator('[data-table-results] tr[data-record-id]')).to_have_count(1)
    check_workflow_actions(page)
    expect(editor).to_be_visible()
    expect(page.locator('.workflow-steps-modal')).to_have_count(1)
    print('PASS live pagination and search load the matching workflow editor')
    draft = editor.locator('[data-draft="yes"]')
    steps = draft.locator('.workflow-step-row')
    check_layout(page, editor)
    editor.locator('[data-workflow-version]').select_option(index=1)
    expect(draft).to_be_hidden()
    expect(editor.locator('.workflow-step-actions:visible')).to_have_count(0)
    editor.get_by_role('button', name='Return to Draft').click()
    expect(draft).to_be_visible()
    previous = draft_graph()['steps']
    edit = steps.nth(1).locator('.js-workflow-step')
    edit.click()
    expect(page.locator('#stepRole-search')).to_have_value('Plant Manager')
    page.get_by_role('button', name='Cancel').click()
    expect(edit).to_be_focused()
    draft.get_by_role('button', name='Add Approval Step').click()
    form = page.locator('#stepForm')
    expect(form.locator('[name=step_key]')).to_have_value('')
    expect(form.locator('#stepName')).to_be_focused()
    expect(form.locator('#stepRole-search')).to_have_value('')
    expect(form.locator('#stepContext')).to_contain_text('Step 4')
    page.set_viewport_size(dict(width=667, height=350))
    expect(form).to_be_in_viewport(ratio=1)
    expect(form.locator('.modal-footer')).to_be_in_viewport(ratio=1)
    form.locator('#stepName').fill('   ')
    assert not form.locator('#stepName').evaluate('e => e.checkValidity()')
    form.locator('#stepName').fill('Check the release')
    form.locator('#stepApproverType').select_option('user')
    form.locator('#stepUser-search').fill('Josephine')
    page.get_by_role('option', name='Josephine Dagum').click()
    form.get_by_role('button', name='Save Step').click()
    page.locator('#confirmModal').get_by_role('button', name='Cancel').click()
    expect(form.get_by_role('button', name='Save Step')).to_be_focused()
    expect(form.locator('#stepUser-search')).to_have_value('Josephine Dagum')
    form.get_by_role('button', name='Save Step').click()
    confirm_save(page)
    page.set_viewport_size(dict(width=1366, height=768))
    expect(draft).to_be_visible()
    expect(search).to_have_value('Softcopy Create')
    saved = draft_graph()['steps']
    assert saved[:-1] == previous and saved[-1]['name'] == 'Check the release'
    assert saved[-1]['approver']['type'] == 'user' and saved[-1]['approver']['value'] == 5
    print('PASS cancel edit, restore focus and append a step without overwriting an approver')

    for index, name in [(1, 'Review and lock'), (2, 'Release the file')]:
        steps.nth(index).locator('.js-workflow-step').click()
        form.locator('#stepName').fill(name)
        form.get_by_role('button', name='Save Step').click()
        confirm_save(page)
        expect(steps.nth(index)).to_contain_text(name)
        expect(draft.locator('[name=document_lock_step_key]')).to_have_value('step_2')
        expect(draft.locator('[name=finalize_step_key]')).to_have_value('step_3')
    print('PASS editing step names retains both file approvers')

    lock = draft.locator('[name=document_lock_step_key]')
    final_file = draft.locator('[name=finalize_step_key]')
    publish = draft.locator('[action$="/publish"] button')
    files = draft.locator('.workflow-files')
    save = files.locator('button[type=submit]')
    final_file.select_option('step_2')
    expect(files.get_by_role('status')).to_contain_text('must come after')
    expect(save).to_be_disabled()
    expect(publish).to_be_disabled()
    files.get_by_role('button', name='Undo').click()
    expect(publish).to_be_enabled()
    expect(steps.first.get_by_label('Move step up')).to_be_disabled()
    expect(final_file).to_have_value('step_3')
    lock.select_option('')
    expect(save).to_be_enabled()
    expect(edit).to_be_disabled()
    save.click()
    confirm_save(page)
    expect(lock).to_have_value('')
    expect(final_file).to_have_value('step_3')
    expect(steps.nth(2)).to_contain_text('Uploads final file')
    expect(draft).not_to_contain_text('Locks document')
    print('PASS file order validation, unsaved changes, undo and independent final-file assignment')

    editor.locator('.btn-close').click()
    page.locator('select[name=publication]').select_option('draft')
    page.wait_for_url('**/*publication=draft*')
    trigger.click()
    publish.click()
    confirm_save(page)
    expect(editor).to_be_visible()
    expect(editor.locator('[data-workflow-version-panel]:visible .workflow-step-row')).to_have_count(4)
    expect(editor.locator('[data-workflow-version-panel]:visible')).to_contain_text('Uploads final file')
    expect(editor.locator('.js-workflow-step')).to_have_count(0)
    expect(page.locator('select[name=publication]')).to_have_value('draft')
    expect(page.locator('[data-table-results] tr[data-record-id]')).to_have_count(0)
    editor.locator('.btn-close').click()
    page.reload()
    expect(editor).to_have_count(0)
    print('PASS preserve page and search, reopen the published version outside the draft filter once')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        admin = signed_in(browser, base, 'admin')
        admin.set_default_timeout(6000)
        errors = []
        admin.on('pageerror', lambda error: errors.append(str(error)))
        exercise(admin, base)
        check_limits(browser, admin, base)
        assert not errors, errors
