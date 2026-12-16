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
    page.goto(base + 'admin/workflows')
    trigger = page.locator('[data-bs-target="#workflowStepsModal-1"]')
    editor = page.locator('#workflowStepsModal-1')
    expect(trigger).to_have_count(0)
    page.get_by_role('link', name='Next page').click()
    trigger.click()
    expect(editor.locator('.modal-title')).to_have_text('Softcopy Create')
    editor.locator('.btn-close').click()
    page.get_by_role('link', name='Previous page').click()
    expect(editor).to_have_count(0)
    page.locator('#tableFilter [name=q]').fill('Softcopy Create')
    trigger.click()
    expect(editor).to_be_visible()
    expect(page.locator('.workflow-steps-modal')).to_have_count(1)
    print('PASS live pagination and search load the matching workflow editor')
    editor.locator('[action$="/clone"] button').click()
    confirm_save(page)
    page.goto(base + 'admin/workflows?q=Softcopy+Create&workflow=1')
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
    saved = draft_graph()['steps']
    assert saved[:-1] == previous and saved[-1]['name'] == 'Check the release'
    assert saved[-1]['approver']['type'] == 'user' and saved[-1]['approver']['value'] == 5
    print('PASS cancel edit, restore focus and append a step without overwriting an approver')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        admin = signed_in(browser, base, 'admin')
        admin.set_default_timeout(6000)
        errors = []
        admin.on('pageerror', lambda error: errors.append(str(error)))
        exercise(admin, base)
        assert not errors, errors
