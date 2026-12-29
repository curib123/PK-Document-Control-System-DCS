"""Exercise activity tracking in the disposable browser fixture, never the real log."""
import json
from pathlib import Path

from playwright.sync_api import expect
from system_information_browser import capture, demo_site, signed_in
from capture_screenshots import ENV


def exercise(page, base):
    site = Path(ENV['PK_BACKUP_DIR']).resolve().parents[1]
    assert site.parent.name.startswith('pk-dts-documentation-')
    day = '2025-03-18'
    log = site / 'storage/audit' / (day + '.json')
    assert not log.exists()
    data = []

    def event(action, actor, metadata=None, status='success'):
        data.append(dict(timestamp=f'{day}T17:{len(data):02}:00+08:00', actor_id=actor, action=action,
                         metadata=metadata or {}, status=status, ip_address='2001:db8::3' if actor else None))

    for _ in range(10):
        event('view/dashboard', 1)
    event('auth/login', 0, status='failed')
    event('documents/hardcopy/save', 1, {'reason': 'The record has changed.'}, 'failed')
    event('documents/hardcopy/save', 2, {
        'before': {'hardcopy_documents:9': {'title':'Visitor manual', 'sequence_number':'12'}},
        'after': {'hardcopy_documents:9': {'title':'Site manual', 'sequence_number':'13'}}
    })
    event('documents/hardcopy/save', 2, {
        'before': {'hardcopy_documents:9': {'title':'Site manual', 'sequence_number':'13'}},
        'after': {'hardcopy_documents:9': {'title':'Quality manual', 'sequence_number':'14',
            'active':1, 'description':'Reception copy', 'revision_level':'01', 'status':'active',
            'document_number':'QC-001', 'page_number':10, 'password_hash':'private-test-value'}}
    })
    log.write_text(json.dumps(data), encoding='utf-8')
    url = base + 'admin/audit'
    page.goto(url + f'?period=custom&from={day}&to={day}')
    rows = page.locator('.activity-table tr[data-record-id]')
    ids = lambda: rows.evaluate_all('els => els.map(e => e.dataset.eventReference)')
    total = page.locator('[data-result=""] span')
    expect(total).to_have_text('14')
    expect(page.locator('#tablePeriod')).to_have_value('custom')
    first_page = ids()
    capture(page, 'activity-filtered')
    event('view/documents/softcopy', 2)
    log.write_text(json.dumps(data), encoding='utf-8')
    page.get_by_role('link', name='Next page').click()
    expect(rows).to_have_count(4)
    assert not set(ids()).intersection(first_page)
    page.get_by_role('link', name='Previous page').click()
    expect(rows).to_have_count(10)
    assert ids() == first_page
    # Reopen the filter without the pagination cutoff to include new activity.
    page.goto(url + f'?period=custom&from={day}&to={day}')
    expect(total).to_have_text('15')
    page.locator('.activity-sort').click()
    expect(rows.first).to_have_attribute('data-event-reference', 'ACT-20250318-0001')
    page.locator('[data-result=failed]').click()
    expect(rows).to_have_count(2)
    expect(rows.first).to_contain_text('Not recorded')
    rows.last.locator('.js-view').click()
    modal = page.locator('#viewModal')
    expect(modal.locator('.activity-failure')).to_contain_text('The record has changed.')
    modal.locator('.btn-close').click()
    expect(modal).to_be_hidden()
    page.locator('[data-result=""]').click()
    expect(rows).to_have_count(10)
    page.locator('select[name=type]').select_option('changes')
    expect(rows).to_have_count(2)
    page.locator('.activity-user a').first.click()
    expect(page.locator('.activity-scope')).to_be_visible()
    page.locator('[data-table-clear]').click()
    expect(page.locator('#tablePeriod')).to_have_value('all')
    expect(page.locator('.activity-scope')).to_have_count(0)
    print('PASS pinned pages, refresh, sort, result counts, date, failure, type and user filters')

    search = page.get_by_role('searchbox', name='Search activity')
    search.fill('private-test-value')
    expect(page.locator('.empty-state')).to_be_visible()
    search.fill('Visitor manual')
    expect(rows).to_have_count(1)
    expect(rows.first).to_contain_text('Site manual')
    rows.first.locator('.activity-time').click()
    expect(modal.locator('.activity-changes')).to_be_visible()
    modal.get_by_role('link', name='Record history').click()
    expect(rows).to_have_count(2)
    expect(page.locator('.activity-scope')).to_contain_text('Hardcopy #9')
    page.emulate_media(color_scheme='dark')
    expect(page.locator('html')).to_have_attribute('data-theme', 'dark')
    rows.first.locator('.js-view').click()
    expect(modal.locator('.activity-technical')).not_to_have_attribute('open', '')
    expect(modal.locator('.activity-changes tbody td')).to_have_count(16)
    assert 'private-test-value' not in page.content()
    capture(page, 'activity-comparison-dark')
    field_filter = modal.get_by_role('searchbox', name='Search changes')
    field_filter.fill('QC-001')
    expect(modal.locator('.activity-changes tbody td:visible')).to_have_text(['—', 'QC-001'])
    field_filter.fill('No such change')
    expect(modal.locator('.activity-message')).to_be_visible()
    field_filter.fill('')
    modal.get_by_role('button', name='Next activity').click()
    expect(modal.locator('.activity-changes tbody td')).to_have_text(['Visitor manual', 'Site manual', '12', '13'])
    modal.get_by_role('button', name='Previous activity').click()
    reference = modal.locator('.activity-reference')
    expect(reference).to_contain_text('ACT-20250318-0014')
    page.evaluate("""Object.defineProperty(navigator, 'clipboard', {configurable:true,
        value:{writeText:async text => {window.testCopy = text}}})""")
    reference.click()
    assert page.evaluate('window.testCopy') == 'ACT-20250318-0014'
    page.evaluate("Object.defineProperty(navigator, 'clipboard', {value:undefined})")
    reference.click()
    assert page.evaluate('window.getSelection().toString()') == 'ACT-20250318-0014'
    for width in [390,320]:
        page.set_viewport_size({'width':width, 'height':760})
        assert modal.locator('.modal-body').evaluate('e => e.scrollWidth <= e.clientWidth')
        assert modal.locator('.activity-pager').evaluate('e => e.offsetHeight < 50')
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        capture(page, 'activity-record-' + str(width))
    modal.get_by_role('link', name='User activity').click()
    expect(page.locator('.activity-scope')).to_be_visible()
    expect(rows).to_have_count(3)
    search.fill('ACT-20250318-0014')
    expect(rows).to_have_count(1)
    assert ids() == ['ACT-20250318-0014']
    for query in ['type=bad', 'status=bad', 'record=invalid!', 'actor%5B%5D=2', 'until=bad']:
        assert page.request.get(url + '?' + query).status == 400
    print('PASS related histories, approved search, field comparisons, navigation, reference, mobile and invalid filters')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        page = signed_in(browser, base, 'admin')
        page.set_default_timeout(6000)
        page.set_viewport_size({'width':1366,'height':850})
        errors = []
        page.on('pageerror', lambda error: errors.append(str(error)))
        exercise(page, base)
        assert not errors, errors
