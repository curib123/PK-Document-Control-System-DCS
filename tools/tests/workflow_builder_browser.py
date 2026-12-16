"""Exercise workflow editing in a disposable site with synthetic approvers."""
import json

from playwright.sync_api import expect

from dashboard_scope_browser import demo_site, signed_in, sql


def confirm_save(page):
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertMessage')).to_contain_text('Changes saved.')
    page.locator('#appAlertModal .btn-primary').click()
    expect(page.locator('#appAlertModal')).to_be_hidden()


def draft_graph():
    return json.loads(sql("SELECT graph FROM workflow_versions WHERE workflow_id=1 AND status='draft'"))


def exercise(page, base):
    # Different request types can share the same display name.
    sql("UPDATE workflows SET name='Softcopy Request' WHERE request_type IN ('softcopy_create','softcopy_revise')")
    page.goto(base + 'admin/workflows')
    expect(page.get_by_role('heading', name='Workflow Builder')).to_be_visible()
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
    editor.locator('[action$="/clone"] button').click()
    confirm_save(page)
    expect(editor).to_be_visible()
    assert 'page=2' in page.url and 'workflow=' not in page.url
    editor.locator('.btn-close').click()
    page.get_by_role('link', name='Previous page').click()
    expect(editor).to_have_count(0)
    search = page.locator('#tableFilter [name=q]')
    search.fill('Softcopy Create')
    trigger.click()
    expect(page.locator('[data-table-results] tr[data-record-id]')).to_have_count(1)
    expect(editor).to_be_visible()
    expect(page.locator('.workflow-steps-modal')).to_have_count(1)
    print('PASS live pagination and search load the matching workflow editor')
    draft = editor.locator('[data-draft="yes"]')
    steps = draft.locator('.workflow-step-row')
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
    form.locator('#stepName').fill('Check the release')
    form.locator('#stepApproverType').select_option('user')
    form.locator('#stepUser-search').fill('Josephine')
    page.get_by_role('option', name='Josephine Dagum').click()
    form.get_by_role('button', name='Save Step').click()
    confirm_save(page)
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

    editor.locator('.btn-close').click()
    page.locator('select[name=publication]').select_option('draft')
    page.wait_for_url('**/*publication=draft*')
    trigger.click()
    draft.locator('[action$="/publish"] button').click()
    confirm_save(page)
    expect(editor).to_be_visible()
    expect(editor.locator('[data-workflow-version-panel]:visible .workflow-step-row')).to_have_count(4)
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
        assert not errors, errors
