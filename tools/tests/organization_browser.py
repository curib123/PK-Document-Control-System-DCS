"""Exercise the chart in an isolated MariaDB site with synthetic identities."""
import re
from pathlib import Path
from playwright.sync_api import expect

from dashboard_scope_browser import demo_site, signed_in, sql
from system_information_browser import capture

ABOUT = 'system-information/about'
ADMIN = 'admin/system-information/organization'


def update(page, base, action, version, expected=200, files=None, **fields):
    csrf = next(cookie['value'] for cookie in page.context.cookies() if cookie['name'] == 'pk_csrf_cookie')
    fields.update(pk_csrf_token=csrf, confirmed='yes', version=str(version))
    payload = {'multipart': dict(fields, **files)} if files else {'form': fields}
    response = page.request.post(base + ADMIN + '/' + action, **payload, max_redirects=0)
    assert response.status == expected, (action, expected, response.status, response.text()[:500])
    if expected != 403:
        return response.json()


def check_service(browser, base, admin, staff):
    url = base + ABOUT + '/chart'
    guest = browser.new_context(service_workers='block')
    assert guest.request.get(url, max_redirects=0).status in (302, 307)
    guest.close()
    initial = staff.request.get(url).json()
    assert initial['members'] == [] and 'csrf' not in initial
    version = initial['version']
    sample = dict(name='Example', job_title='Director', department='Office', manager_id='')
    for action in ('add', 'edit', 'move', 'remove'):
        update(staff, base, action, version, 403, **sample)
    for field, invalid in [('department', '  '), ('job_title', 'A'*151), ('name', ''), ('manager_id', '0'),
                           ('manager_id', '-3'), ('manager_id', '1invalid'), ('manager_id', '999999')]:
        update(admin, base, 'add', version, 422, **dict(sample, **{field: invalid}))
    update(admin, base, 'add', version, 422, **sample, files={
        'photo': {'name': 'bad.jpg', 'mimeType': 'image/jpeg', 'buffer': b'not a photo'}})
    assert staff.request.get(url).json() == initial
    root = update(admin, base, 'add', version, **sample)
    first = root['id']
    update(admin, base, 'add', version, 409, **sample)
    second = update(admin, base, 'add', version+1, **dict(sample, name='Team lead', manager_id=first))['id']
    third = update(admin, base, 'add', version+2, **dict(sample, name='Analyst', manager_id=second))['id']
    check_reader(staff, base)
    version += 3
    for target in [first, third, 999999]:
        update(admin, base, 'move', version, 422, id=first, manager_id=target)
    update(admin, base, 'move', version, 422, id=second, manager_id=first, before_id=third)
    update(admin, base, 'edit', version, 422, id=first, **dict(sample, manager_id=third, name='Invalid edit'))
    assert 'members' not in staff.request.get(url + '?version=' + str(version)).json()
    assert sql(f'SELECT name FROM organization_members WHERE id={first}') == 'Example'
    promoted = update(admin, base, 'remove', version, id=second)['chart']['members']
    assert {row['id']: row['manager_id'] for row in promoted} == {first: None, third: first}
    moved = update(admin, base, 'move', version+1, id=third, manager_id='', before_id=first)['chart']['members']
    assert [row['id'] for row in moved] == [third, first] and moved[0]['manager_id'] is None
    update(admin, base, 'remove', version+2, id=third)
    update(admin, base, 'remove', version+3, id=first)
    assert staff.request.get(url).json()['members'] == []
    print('PASS chart permissions, invalid input, cycles, stale writes, rollback, promotion and root ordering')


def check_reader(page, base):
    page.goto(base + ABOUT)
    chart = page.locator('#organization-chart')
    expect(chart.locator('.org-tile')).to_have_count(3)
    expect(chart.locator('.org-tree > ul > li > ul > li > ul > li .org-profile strong')).to_have_text('Analyst')
    expect(chart.locator('form,[data-org-edit],.org-grip')).to_have_count(0)
    chart.get_by_role('button', name='View Analyst').click()
    expect(chart.locator('#org-person-manager')).to_have_text('Team lead')
    page.keyboard.press('Escape')
    chart.locator('.org-toggle').first.click()
    expect(chart.locator('.org-tile')).to_have_count(1)
    chart.locator('#org-search').fill('Analyst')
    expect(chart.locator('.org-tile.is-match')).to_contain_text('Analyst')
    chart.locator('[data-tool=collapse]').click()
    expect(chart.locator('.org-tile')).to_have_count(1)
    chart.locator('[data-tool=expand]').click()
    expect(chart.locator('.org-tile')).to_have_count(3)
    chart.locator('[data-tool=in]').click()
    previous = chart.locator('#org-zoom').inner_text()
    chart.locator('[data-tool=out]').click()
    expect(chart.locator('#org-zoom')).not_to_have_text(previous)
    stage = chart.locator('.org-stage').bounding_box()
    before = chart.locator('.org-tile').first.bounding_box()
    page.mouse.move(stage['x']+35, stage['y']+65)
    page.mouse.down()
    page.mouse.move(stage['x']+95, stage['y']+80, steps=6)
    page.mouse.up()
    assert chart.locator('.org-tile').first.bounding_box()['x'] > before['x'] + 45
    chart.locator('[data-tool=fit]').click()
    chart.locator('[data-tool=fullscreen]').click()
    chart.get_by_role('button', name='Exit fullscreen').click()
    expect(chart.get_by_role('button', name='Fullscreen', exact=True)).to_be_visible()
    print('PASS read-only hierarchy, details, collapse, search, zoom, pan and fullscreen')


def save_member(page):
    error = page.locator('#org-error')
    expect(page.locator('#org-save')).to_be_enabled()
    page.locator('#org-save').click()
    page.wait_for_function("!document.querySelector('#org-editor').open || !document.querySelector('#org-error').hidden", timeout=6000)
    assert not error.is_visible(), error.inner_text()


def add_member(page, name, job, dept, parent='', image=False):
    page.locator('#org-add').click()
    page.locator('#org-name').fill(name)
    page.locator('#org-job_title').fill(job)
    page.locator('#org-department').fill(dept)
    page.locator('#org-manager').select_option(value=str(parent))
    if image:
        page.locator('#org-photo').set_input_files(Path(__file__).resolve().parents[2] / 'public/assets/images/peanut-kisses.png')
        expect(page.locator('#org-photo-preview img')).to_be_visible()
        capture(page, 'org-member-editor')
    save_member(page)
    return int(page.locator('.org-tile').filter(has_text=name).get_attribute('data-id'))


def drag_member(page, source, target, fraction=.5, valid=True):
    start = page.locator(f'.org-tile[data-id="{source}"] .org-profile').bounding_box()
    page.mouse.move(start['x']+50, start['y']+45)
    page.mouse.down()
    page.mouse.move(start['x']+65, start['y']+45, steps=3)
    destination = page.locator(f'.org-tile[data-id="{target}"]' if target else '#org-root-zone')
    expect(destination).to_be_visible()
    end = destination.bounding_box()
    page.mouse.move(end['x']+end['width']*fraction, end['y']+end['height']/2, steps=12)
    if valid:
        expect(destination).to_have_attribute('data-drop', 'before' if fraction < .25 else 'after' if fraction > .75 else 'inside')
        with page.expect_response(lambda response: response.url.endswith(ADMIN + '/move') and response.status != 403) as changed:
            page.mouse.up()
        assert changed.value.ok, changed.value.text()
        expect(page.locator('#org-status')).to_have_text('Member moved.')
    else:
        page.mouse.up()
        expect(page.locator('#org-status')).to_contain_text('Cannot move')
    expect(page.locator('#org-editor')).to_be_hidden()


def check_editor(browser, base, admin, staff):
    assert staff.request.get(base + ADMIN).status == 403
    staff.goto(base + ABOUT)
    expect(staff.locator('.org-empty')).to_be_visible()
    admin.set_viewport_size({'width': 1440, 'height': 1000})
    admin.goto(base + 'admin/system-information')
    admin.get_by_role('link', name='Edit chart').click()
    admin.wait_for_url(base + ADMIN)
    # Rotate the HttpOnly form token outside the chart while retaining a valid chart version.
    update(admin, base, 'add', 0, 409, name='Stale', job_title='Lead', department='Sample', manager_id='')
    attempts = []
    admin.on('response', lambda res: attempts.append(res.status) if res.url.endswith(ADMIN + '/add') else None)
    director = add_member(admin, 'Emma Flores', 'General Manager', 'Executive Office', image=True)
    assert attempts == [403, 200], attempts
    assert sql('SELECT COUNT(*) FROM organization_members') == '1'
    print('PASS changed form token recovered once without duplicating the member')
    lead = add_member(admin, 'Miguel Torres', 'Finance Manager', 'Finance', director)
    operations = add_member(admin, 'Maya Santos', 'Operations Manager', 'Operations', director)
    clerk = add_member(admin, 'June Lim', 'Clerk', 'Finance', lead)
    expect(staff.locator('.org-tile')).to_have_count(4, timeout=16000)
    avatar = staff.locator('.org-profile img').first
    expect(avatar).to_be_visible()
    assert avatar.evaluate('async img => { await img.decode(); return [img.naturalWidth, img.naturalHeight]; }') == [320, 320]
    photo_url = avatar.get_attribute('src')
    guest = browser.new_context(service_workers='block')
    assert guest.request.get(photo_url, max_redirects=0).status in (302,307)
    guest.close()
    assert staff.request.get(photo_url).headers['content-type'].startswith('image/jpeg')
    admin.get_by_role('button', name='Edit Emma Flores').click()
    expect(admin.locator('#org-manager option')).to_have_count(1)
    admin.locator('#org-photo').set_input_files(Path(__file__).resolve().parents[2] / 'public/assets/images/building.jpg')
    expect(admin.locator('#org-photo-preview img')).to_have_attribute('src', re.compile('^blob:'))
    save_member(admin)
    assert staff.request.get(photo_url).status == 404
    photo_url = admin.locator('.org-profile img').first.get_attribute('src')
    assert staff.request.get(photo_url).ok
    admin.get_by_role('button', name='Edit Emma Flores').click()
    admin.locator('#org-clear-photo').click()
    save_member(admin)
    assert staff.request.get(photo_url).status == 404
    expect(admin.locator(f'.org-tile[data-id="{director}"] .org-avatar')).to_have_text('EF')
    admin.get_by_role('button', name='Edit June Lim').click()
    admin.locator('#org-job_title').fill('Shift Supervisor')
    admin.locator('#org-department').fill('Operations')
    admin.locator('#org-manager').select_option(str(operations))
    save_member(admin)
    assert sql(f'SELECT manager_id FROM organization_members WHERE id={clerk}') == str(operations)
    capture(admin, 'org-admin')
    drag_member(admin, director, clerk, valid=False)
    drag_member(admin, operations, lead, .1)
    assert sql(f'SELECT sort_order FROM organization_members WHERE id={operations}') == '1'
    drag_member(admin, operations, lead, .9)
    drag_member(admin, operations, lead)
    assert sql(f'SELECT manager_id FROM organization_members WHERE id={operations}') == str(lead)
    assert sql(f'SELECT manager_id FROM organization_members WHERE id={clerk}') == str(operations)
    drag_member(admin, operations, None)
    assert sql(f'SELECT manager_id FROM organization_members WHERE id={operations}') == 'NULL'
    drag_member(admin, operations, director)
    admin.reload()
    expect(admin.locator(f'.org-tile[data-id="{director}"] + ul > li > .org-tile')).to_have_count(2)
    print('PASS pointer drag changes managers, moves whole branches, reorders peers and blocks cycles')
    admin.get_by_role('button', name='Edit Maya Santos').click()
    admin.locator('#org-remove').click()
    expect(admin.locator('#org-removal')).to_contain_text('1 direct report will move under Emma Flores')
    save_member(admin)
    assert sql(f'SELECT manager_id FROM organization_members WHERE id={clerk}') == str(director)
    assert sql(f'SELECT sort_order FROM organization_members WHERE id={lead}') == '1'
    print('PASS automatic staff refresh, private photos, initials, editing, reparenting and confirmed removal')
    check_touch_and_history(base, admin, lead, clerk)


def check_touch_and_history(base, page, lead, clerk):
    page.set_viewport_size({'width': 390, 'height': 844})
    page.locator('#themeToggle').click()
    page.locator('[data-tool=fit]').click()
    capture(page, 'org-mobile')
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    assert page.locator('.org-stage').evaluate("""stage => {
        const bounds = stage.getBoundingClientRect();
        return [...stage.querySelectorAll('.org-tile')].every(tile => {
            const card = tile.getBoundingClientRect();
            return card.left >= bounds.left && card.right <= bounds.right;
        });
    }""")
    session = page.context.new_cdp_session(page)
    session.send('Emulation.setTouchEmulationEnabled', {'enabled': True, 'maxTouchPoints': 2})

    def touch(kind, member=None):
        points = []
        if member:
            card = page.locator(f'.org-tile[data-id="{member}"] .org-profile').bounding_box()
            points.append(dict(x=card['x']+card['width']/2, y=card['y']+card['height']/2))
        session.send('Input.dispatchTouchEvent', {'type': kind, 'touchPoints': points})

    touch('touchStart', clerk)
    touch('touchMove', lead)
    expect(page.locator('#org-drag-label')).to_contain_text('Report to Miguel Torres')
    with page.expect_response(lambda response: response.url.endswith(ADMIN + '/move') and response.status != 403) as response:
        touch('touchEnd')
    assert response.value.ok
    expect(page.locator('#org-status')).to_have_text('Member moved.')
    assert sql(f'SELECT manager_id FROM organization_members WHERE id={clerk}') == str(lead)
    session.send('Emulation.setTouchEmulationEnabled', {'enabled': False})
    session.detach()
    page.get_by_role('button', name='Edit June Lim').click()
    expect(page.locator('#org-manager')).to_have_value(str(lead))
    capture(page, 'org-mobile-edit')
    assert page.locator('#org-editor').evaluate('e => e.scrollWidth <= e.clientWidth')
    page.keyboard.press('Escape')
    page.set_viewport_size({'width': 1366, 'height': 850})
    page.goto(base + 'admin/audit?q=organization%2Fmove&status=success')
    expect(page.locator('tr[data-record-id]').first).to_contain_text('127.0.0.1')
    page.locator('tr[data-record-id] .js-view').first.click()
    changes = page.locator('#viewModal .activity-changes')
    expect(changes).to_contain_text('Emma Flores')
    expect(changes).to_contain_text('Miguel Torres')
    print('PASS dark mode, phone layout, touch drag and old/new manager in Activity Logs')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        admin = signed_in(browser, base, 'admin')
        staff = signed_in(browser, base, 'staff')
        errors = []
        for page in [admin,staff]:
            page.set_default_timeout(8000)
            page.on('pageerror', lambda error: errors.append(str(error)))
        check_service(browser, base, admin, staff)
        check_editor(browser, base, admin, staff)
        assert not errors, errors
