"""Exercise requester popups through real workflow decisions on a disposable site."""
from dashboard_scope_browser import demo_site, signed_in, sql, expect
from revision_template_browser import post


def pending(page, base):
    response = page.request.get(base + 'notifications/tasks')
    assert response.ok, response.status
    return [item for item in response.json()['tasks'] if item['kind'] == 'request']


def claim(page, base, key):
    token = next(c['value'] for c in page.context.cookies() if c['name'] == 'pk_csrf_cookie')
    response = page.request.post(base + 'notifications/tasks/claim',
                                 form={'keys[]': key, 'pk_csrf_token': token})
    assert response.ok, response.status
    return response.json()['tasks']


def exercise(browser, base):
    requester = signed_in(browser, base, 'staff')
    leader = signed_in(browser, base, 'leader')
    manager = signed_in(browser, base, 'manager')
    request_id = sql("SELECT id FROM requests WHERE reference='DEMO-2026-002'")
    decision = base + 'my-tasks/softcopy/decide'
    popup = requester.locator('#taskNotificationModal')
    link = popup.locator('#taskNotificationList a')
    requester.goto(base + 'my-requests')
    assert not pending(requester, base)
    requester.locator('[data-new-request]').click()
    expect(requester.locator('#editModal')).to_be_visible()
    post(manager, decision, id=request_id, decision='rejected', remark='Wrong reviewer')
    assert not pending(requester, base)
    expect(leader.locator('#taskNotificationTitle')).to_have_text('Approval needed')
    expect(leader.locator('#taskNotificationList a').filter(has_text='DEMO-2026-002')).to_be_visible()
    post(leader, decision, id=request_id, decision='approved')
    update, = pending(requester, base)
    assert update['request_reference'] == 'DEMO-2026-002'
    assert not pending(manager, base)
    assert not claim(manager, base, update['key'])
    # A poll while the requester is editing must defer the popup and its claim.
    with requester.expect_response('**/notifications/tasks'):
        requester.evaluate("document.dispatchEvent(new Event('visibilitychange'))")
    expect(popup).to_be_hidden()
    assert pending(requester, base) == [update]
    requester.locator('#editModal .btn-close').click()
    expect(popup).to_be_visible()
    expect(popup.locator('h2')).to_have_text('Request updates')
    expect(link).to_contain_text('Step approved')
    expect(link).to_contain_text('Plant Manager')
    assert not claim(requester, base, update['key'])
    link.click()
    requester.wait_for_url('**/my-requests?**')
    expect(requester.locator('tr[data-record-id]')).to_have_count(1)
    expect(requester.locator('tr[data-record-id]')).to_contain_text('DEMO-2026-002')
    assert not pending(requester, base)
    print('PASS owner-only alert, editor deferral, one claim and filtered My Requests link')

    post(manager, decision, id=request_id, decision='returned', remark='Please review again')
    previous, = pending(requester, base)
    assert 'Returned to Noted By' in previous['label']
    post(leader, decision, id=request_id, decision='returned', remark='Please revise')
    assert not claim(requester, base, previous['key'])
    # Let the regular background poll discover the latest update without a reload.
    expect(popup).to_be_visible(timeout=23000)
    expect(link).to_have_count(1)
    expect(link).to_contain_text('Returned to you')
    popup.locator('.btn-close').click()
    expect(popup).to_be_hidden()
    assert not pending(requester, base)
    print('PASS live polling, newer returns supersede older alerts and dismissal does not repeat')

    transfer = sql("SELECT id FROM transfers WHERE status='in_transit' AND recipient_id=6")
    post(leader, base + 'my-tasks/hardcopy-transfer/accept', id=transfer)
    requester.goto(base + 'dashboard')
    expect(popup).to_be_visible()
    expect(link).to_contain_text('Transfer completed')
    assert not pending(requester, base)
    print('PASS transfer receipt shown on page load')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        exercise(browser, base)
