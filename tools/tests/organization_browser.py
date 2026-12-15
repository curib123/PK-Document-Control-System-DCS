"""Exercise the chart in an isolated MariaDB site with synthetic identities."""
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
    assert initial['members'] == []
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


if __name__ == '__main__':
    with demo_site() as (browser, base):
        admin = signed_in(browser, base, 'admin')
        staff = signed_in(browser, base, 'staff')
        check_service(browser, base, admin, staff)
