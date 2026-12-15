"""Film real sample requests on a disposable copy of the site. Never use a live base URL."""
from datetime import date, timedelta
import json
from pathlib import Path
import shutil
import sys
from tempfile import TemporaryDirectory

from playwright.sync_api import expect

HERE = Path(__file__).resolve().parent
sys.path.insert(0, str(HERE.parent))
import capture_guide as guide
from capture_screenshots import demo_site, sql, insert, PASSWORD, pymupdf

EXAMPLES = HERE / 'examples'
example = {}
today = date.today()
EDIT = '#editModal .modal-content'
ACT = '#actionModal .modal-content'
CONF = '#confirmModal .modal-content'
TEMPLATE = b'Receiving checklist\nCheck delivery date and seal before acceptance.\n'
BASE_DOC = 'Receiving Checklist'
SUPPLIER = 'Supplier Packing Guide'
REFERENCE = 'Sample Supplier Reference'
PAPER = 'Receiving Log'
OLD = 'Expired Stock Card'
SCAN = 'Signed Delivery Slip'
FOLDER = 'Receiving Records'
SUBJECTS = {
    'softcopy_create': 'Standardize delivery checks',
    'softcopy_revision_template': 'Prepare a revision of the checklist',
    'softcopy_revise': 'Add a seal check to the checklist',
    'external_create': 'Register the supplier packing guide',
    'external_revise': 'Update the sample supplier reference',
    'scanned_category_create': 'Group signed receiving records',
    'scanned_create': 'File the signed delivery slip',
    'scanned_update': 'Add the receiving desk to the description',
    'scanned_delete': 'Remove a duplicate scan after verification',
    'transfer': 'Move the receiving log to Cabinet B',
    'access': 'Read the procedure for a short review',
    'assignment': 'Maintain the sample quality procedure',
    'disposal': 'Retire an expired stock card',
}


def pdf(title, detail):
    with pymupdf.open() as doc:
        page = doc.new_page()
        page.insert_text((50, 74), title, fontsize=22)
        page.insert_text((50, 134), detail, fontsize=14)
        page.insert_text((50, 196), 'TRAINING EXAMPLE     /     PK DOCUMENT CONTROL', fontsize=10)
        return dict(name=title + '.pdf', mimeType='application/pdf', buffer=doc.tobytes())


def capture(page, key, region, **targets):
    """Record the actual locations of the visible fields for the animated focus rings."""
    el = page.locator(region).first if isinstance(region, str) else region
    el.wait_for(state='visible')
    page.wait_for_timeout(230)
    el.screenshot(path=OUT / (key + '.png'), animations='disabled')
    box = el.bounding_box()
    marks = {}
    for name, sel in targets.items():
        if sel.startswith('@'):
            field = el.locator(guide.Screen.FIELD + ':visible:has(#' + sel[1:] + ')').last
        else:
            field = el.locator(sel + ':visible').first
        b = field.bounding_box()
        assert b and b['width'] > 0 and b['height'] > 0, (key, name, sel)
        marks[name] = {**b, 'x': b['x'] - box['x'], 'y': b['y'] - box['y']}
        assert all(-1 <= marks[name][axis] <= box[dimension] - b[dimension] + 1
                   for axis, dimension in [('x', 'width'), ('y', 'height')]), (key, name, marks[name])
    example[key] = dict(file=key + '.png', width=box['width'], height=box['height'], marks=marks)


def visit(page, route):
    response = page.goto(page.base + route)
    assert response.status == 200, route
    page.wait_for_timeout(300)
    page.locator('.modal.show:is(#taskNotificationModal,#retentionNotificationModal)').first.wait_for(state='hidden')


def login(browser, base, user):
    page = browser.new_page(viewport={'width': 1600, 'height': 1460}, device_scale_factor=1.5,
                            service_workers='block', reduced_motion='reduce')
    page.base = base
    page.set_default_timeout(15000)
    # A notification can arrive after navigation has settled. Dismiss it when Bootstrap
    # finishes showing it, without bypassing any form, decision or confirmation.
    page.add_init_script("""document.addEventListener('shown.bs.modal', e => {
      if (e.target.matches('#taskNotificationModal,#retentionNotificationModal'))
        bootstrap.Modal.getInstance(e.target).hide();
    });""")
    visit(page, 'login')
    page.locator('[name=login]').fill('demo-' + user)
    page.locator('[name=password]').fill(PASSWORD)
    page.locator('[name=password]').press('Enter')
    page.wait_for_url(lambda url: '/login' not in url)
    return page


def submit(page, button='#confirmProceed'):
    with page.expect_navigation(wait_until='domcontentloaded', timeout=15000):
        page.locator(button).click()
    page.wait_for_timeout(240)
    message = page.locator('#appAlertMessage')
    if message.is_visible():
        print(message.inner_text()[:150], flush=True)


def admin_setup(p):
    visit(p, 'admin/roles')
    p.locator('[data-title="Add Role"]').first.click()
    p.locator('#roleName').fill('Scan Editor')
    capture(p, 'admin-role', '#editModal .role-basics', name='#roleName', active='.role-status-toggle')
    group = '#editModal fieldset:has(legend:text-is("Scanned Documents"))'
    for label in ['Request Update', 'Request Deletion']:
        p.locator(group).locator('label').filter(has_text=label).click()
    capture(p, 'admin-scan', group, update='label:has-text("Request Update")',
            delete='label:has-text("Request Deletion")')
    p.locator('#editModal button[type=submit]').click()
    submit(p)
    role_id = sql("SELECT id FROM roles WHERE name='Scan Editor'")
    assert role_id
    visit(p, 'admin/users')
    p.locator('[data-title="Add User"]').first.click()
    for key, text in dict(first_name='Mia', last_name='Reyes', username='mia.reyes', position_title='Receiving Clerk').items():
        p.locator('#u-' + key).fill(text)
    p.locator('#u-role').select_option('5')
    p.locator('#u-leader').select_option('6', force=True)
    capture(p, 'admin-new', EDIT, name='@u-first_name', username='@u-username', position='@u-position_title',
            role='@u-role', leader='@u-leader', save='button[type=submit]')
    p.locator('#editModal button[type=submit]').click()
    submit(p)
    assert sql("SELECT require_password_change,leader_id FROM users WHERE username='mia.reyes'") == '1\t6'
    # Do not capture credentials. Edit a different, pre-seeded Staff user for the exercises.
    visit(p, 'admin/users')
    p.locator('tbody tr:has-text("Josephine Dagum") button.js-edit').first.click()
    p.locator('.role-pill-label:has-text("Scan Editor")').click()
    capture(p, 'admin-staff', EDIT, roles='.role-pill-list', leader='@u-leader', save='button[type=submit]')
    p.locator('#editModal button[type=submit]').click()
    submit(p)
    route = 'admin/workflows?q=Softcopy+Create'
    visit(p, route)
    p.get_by_text('Step Actions', exact=True).first.click()
    p.get_by_text('Create Next Draft', exact=True).first.click()
    submit(p)
    visit(p, route)
    p.get_by_text('Step Actions', exact=True).first.click()
    p.get_by_text('Validate & Publish', exact=True).first.click()
    submit(p)
    assert sql("SELECT version_number FROM workflow_versions WHERE workflow_id=1 AND is_default=1 AND status='published'") == '2'


def fill_sample(p, kind):
    visit(p, 'my-requests')
    p.get_by_role('button', name='New Request').first.click()
    picker = p.locator('#requestActionPicker')
    actions = picker.locator('optgroup option').evaluate_all(
        'opts => Object.fromEntries(opts.map(o => [o.value,o.textContent.trim()]))')
    assert set(SUBJECTS) == set(actions), actions
    example['_actions'] = actions
    picker.select_option(kind)
    p.wait_for_timeout(250)
    form = p.locator(guide.REQUEST_FORM)
    marks = {'action': '#requestActionPicker', 'submit': '#requestFormSubmit'}

    def field(key):
        marks[key] = '@' + key
        return form.locator('#' + key)

    def choose(key, value):
        field(key).select_option(str(value), force=True)
        p.wait_for_timeout(140)

    reason = SUBJECTS[kind]
    plus = str(today + timedelta(days=30))
    if kind.startswith('softcopy_'):
        field('reqSubject').fill(reason)
        if kind != 'softcopy_create':
            choose('reqSoftcopy', sql("SELECT id FROM softcopy_documents WHERE title='Receiving Checklist'"))
        if kind == 'softcopy_create':
            field('reqTitle').fill(BASE_DOC)
            choose('reqCategory', 1)
        elif kind == 'softcopy_revise':
            field('reqTitle').fill(BASE_DOC)
            field('revisionPages').fill('1')
        if kind != 'softcopy_revision_template':
            field('revisionFile').set_input_files(pdf(BASE_DOC, 'Check date.' if kind.endswith('create') else 'Check date and seal.'))
    elif kind.startswith('external_'):
        field('externalRequestSubject').fill(reason)
        revise = kind == 'external_revise'
        if revise:
            # The newly registered packing guide was locked at manager approval.
            # Demonstrate revision on the separately seeded, unlocked issue.
            assert form.locator('#reqExternal option:disabled').filter(has_text=SUPPLIER).count() == 1
            choose('reqExternal', 1)
        field('externalRequestTitle').fill(REFERENCE if revise else SUPPLIER)
        field('externalRequestNumber').fill('REF-13' if revise else 'SUP-42')
        choose('externalRequestCategory', 1)
        attachment = pdf(REFERENCE + ' v2', 'Updated label.') if revise else pdf(SUPPLIER + ' v1', 'Packing instructions.')
        field('externalRequestAttachment').set_input_files(attachment)
    elif kind.startswith('scanned_'):
        field('scannedRequestSubject').fill(reason)
        if kind == 'scanned_category_create':
            field('scanTitle').fill(FOLDER)
            choose('scanParent', 1)
        elif kind == 'scanned_create':
            field('scanTitle').fill(SCAN)
            field('scanDescription').fill('Signed copy of delivery 42')
            choose('scanCategory', sql("SELECT id FROM scanned_categories WHERE name='Receiving Records'"))
            field('scanRetentionStart').fill(str(today))
            field('scanRetentionEnd').fill(str(today + timedelta(days=365)))
            field('scanFiles').set_input_files(pdf(SCAN, 'Sample delivery 42. Received at the front desk.'))
        else:
            choose('scanDocument', sql("SELECT id FROM scanned_documents WHERE title='Signed Delivery Slip'"))
            if kind == 'scanned_update':
                field('scanDescription').fill('Delivery 42 signed at the receiving desk')
    elif kind == 'transfer':
        choose('transferSource', sql("SELECT id FROM hardcopy_documents WHERE title='Receiving Log'"))
        choose('transfer-location', 2)
        choose('transferRecipient', 6)
        field('transferSubject').fill(reason)
    elif kind == 'disposal':
        field('disposalRequestSubject').fill(reason)
        choose('disposalDocumentDomain', 'hardcopy')
        choose('disposalRequestHardcopy', sql("SELECT id FROM hardcopy_documents WHERE title='Expired Stock Card'"))
        choose('requestDisposalReason', 'other')
        field('requestDisposalOther').fill('Retention period ended')
    else:
        field('accessRequestSubject').fill(reason)
        choose('accessRequestSoftcopy', 1)
        marks['recipient'] = '#accessRequestUser'
        if kind == 'access':
            field('accessRequestExpires').fill(plus)
    # Long forms scroll inside the dialog. Show the top and the final fields separately.
    if kind in ('transfer', 'scanned_create'):
        picker.evaluate('(el) => el.scrollIntoView({block:"center"})')
        initial = (['action', 'transferSource'] if kind == 'transfer' else
                   ['action', 'scannedRequestSubject', 'scanTitle', 'scanDescription', 'scanCategory'])
        capture(p, kind, EDIT, **{key: marks.pop(key) for key in initial})
        field_id = '#transferSubject' if kind == 'transfer' else '#scanFiles'
        form.locator(field_id).evaluate('(el) => el.scrollIntoView({block:"center"})')
        capture(p, kind + '-bottom', EDIT, **marks)
    else:
        capture(p, kind, EDIT, **marks)
    p.locator('#requestFormSubmit').click()
    if kind == 'softcopy_create':
        capture(p, 'send', CONF, confirm='#confirmProceed')
    submit(p)
    rows = sql("SELECT id,reference,status FROM requests WHERE requested_by=5 AND type=" +
               guide.cs.literal(kind) + " ORDER BY id DESC LIMIT 1").split('\t')
    assert rows[-1] == 'submitted', rows
    if kind == 'softcopy_create':
        visit(p, 'my-requests?period=all&q=' + rows[1])
        p.get_by_role('row').filter(has_text=rows[1]).get_by_role('button', name='View', exact=True).click()
        p.get_by_role('tab', name='Approval Process Timeline', exact=True).click()
        capture(p, 'demo-timeline', guide.VIEW_MODAL, timeline='[role=tab]:has-text("Approval Process Timeline")')
    return int(rows[0]), rows[1]


def approvals(users, kind, rid, ref):
    stages = []
    for _ in range(4):
        step = sql(f"SELECT assignment FROM workflow_steps WHERE request_id={rid} AND status='active'")
        if not step:
            break
        assignee = json.loads(step)
        role = assignee['type']
        actor = ({2: 'controller', 3: 'manager'}[int(assignee['value'])] if role == 'role'
                 else {'requester': 'staff', 'requester_leader': 'leader'}[role])
        stages.append(actor)
        p = users[actor]
        visit(p, 'my-tasks?period=all&q=' + ref)
        row = p.get_by_role('row').filter(has_text=ref)
        btn = row.get_by_role('button', name='Review request', exact=True)
        btn.click()
        approve = p.get_by_role('button', name='Approve', exact=True)
        expect(approve).to_be_visible()
        if len(stages) == 1:
            capture(p, kind + '-review', guide.VIEW_MODAL, approve='button:has-text("Approve")')
        approve.click()
        if kind.startswith('softcopy_') and actor == 'controller':
            if kind == 'softcopy_revision_template':
                p.locator('#actionFinalFile').set_input_files(
                    dict(name='Receiving Checklist.txt', mimeType='text/plain', buffer=TEMPLATE))
                p.locator('#actionTemplateExpiry').fill(str(today + timedelta(days=14)))
                capture(p, 'approve-template', ACT, file='#actionFinalFile', expiry='#actionTemplateExpiry', save='#actionContinue')
            else:
                link = p.locator('#actionFinalDownload')
                res = p.request.get(link.get_attribute('href'))
                assert res.ok and res.body().startswith(b'%PDF')
                with pymupdf.open(stream=res.body(), filetype='pdf') as doc:
                    doc[0].insert_text((50, 246), 'Document Control    /    Final issue')
                    final = dict(name='Checklist - final.pdf', mimeType='application/pdf', buffer=doc.tobytes())
                p.locator('#actionFinalFile').set_input_files(final)
                capture(p, 'final-'+kind, ACT, download='#actionFinalDownload', file='#actionFinalFile', save='#actionContinue')
            submit(p, '#actionContinue')
        else:
            if kind == 'softcopy_create' and actor == 'leader':
                capture(p, 'noted', CONF, confirm='#confirmProceed')
            submit(p)
        assert sql(f"SELECT count(*) FROM workflow_steps WHERE request_id={rid} AND status='approved'") == str(len(stages))
    if kind == 'transfer':
        assert sql(f'SELECT status FROM requests WHERE id={rid}') == 'approved'
        for actor, label, status in [('staff', 'Dispatch', 'in_transit'), ('leader', 'Accept', 'accepted')]:
            p = users[actor]
            visit(p, 'my-tasks?request_category=hardcopy-transfer&period=all')
            row = p.get_by_role('row').filter(has_text=PAPER)
            row.get_by_role('button', name=label, exact=True).click()
            capture(p, 'move-' + label, CONF, confirm='#confirmProceed')
            submit(p)
            assert sql(f'SELECT status FROM transfers WHERE request_id={rid}') == status
    return stages


def check_result(p, kind, rid, ref):
    state = sql(f'SELECT status FROM requests WHERE id={rid}')
    assert state == ('approved' if kind == 'softcopy_revision_template' else 'completed'), (state, ref)
    visit(p, 'my-requests?period=all&q=' + ref)
    row = p.get_by_role('row').filter(has_text=ref)
    expect(row).to_contain_text(state.title())
    capture(p, kind + '-receipt', row)
    if kind == 'softcopy_revision_template':
        url = row.get_by_role('link', name='Download Template', exact=True).get_attribute('href')
        assert p.request.get(url).body() == TEMPLATE
    elif kind.startswith(('softcopy_', 'external_')):
        domain = kind.split('_')[0]
        title = {'external_create': SUPPLIER, 'external_revise': REFERENCE}.get(kind, BASE_DOC)
        rev = sql(f"SELECT r.revision_number FROM {domain}_documents d JOIN {domain}_revisions r "
                  f"ON r.id=d.current_revision_id WHERE d.title='{title}'")
        assert int(rev) == (2 if kind.endswith('_revise') else 1), rev
    elif kind == 'scanned_category_create':
        assert sql("SELECT count(*) FROM scanned_categories c JOIN scanned_category_allocations a ON c.id=a.category_id "
                   "WHERE c.name='Receiving Records' AND a.user_id=5") == '1'
    elif kind.startswith('scanned_'):
        status, desc = sql("SELECT status,description FROM scanned_documents WHERE title='Signed Delivery Slip'").split('\t')
        assert status == ('deleted' if kind == 'scanned_delete' else 'active')
        if kind == 'scanned_update':
            assert 'receiving desk' in desc
        if kind != 'scanned_delete':
            assert sql("SELECT count(*) FROM files f JOIN scanned_documents d ON d.id=f.document_id "
                       "WHERE f.domain='scanned' AND d.title='Signed Delivery Slip' AND f.status='approved'") == '1'
    elif kind == 'access':
        assert sql(f"SELECT user_id,document_id,DATE(expires_at) FROM access_grants WHERE request_id={rid}") == (
            '5\t1\t' + str(today + timedelta(days=30)))
    elif kind == 'assignment':
        assert sql("SELECT active FROM assignments WHERE softcopy_id=1 AND user_id=5") == '1'
    elif kind == 'disposal':
        assert sql("SELECT status FROM hardcopy_documents WHERE title='Expired Stock Card'") == 'disposed'
    elif kind == 'transfer':
        assert sql("SELECT holder_id,location_id FROM hardcopy_documents WHERE title='Receiving Log'") == '6\t2'
    return state


def run():
    tests = {}
    errors = []
    with demo_site() as (browser, base):
        guide.extra_seed()
        sql("UPDATE external_documents SET created_by=5,document_number='REF-13' WHERE id=1")
        for title in (PAPER, OLD):
            insert('hardcopy_documents', title=title, holder_id=5, area_id=1, specific_id=1, location_id=1,
                   created_by=1, creation_source='direct', creation_reason='Receiving department training')
        admin_setup(login(browser, base, 'admin'))
        print('PASS admin setup and publication', flush=True)
        users = {name: login(browser, base, name) for name in ('staff', 'leader', 'manager', 'controller')}
        for kind in SUBJECTS:
            print('START', kind, flush=True)
            try:
                rid, ref = fill_sample(users['staff'], kind)
                stages = approvals(users, kind, rid, ref)
                state = check_result(users['staff'], kind, rid, ref)
                tests[kind] = dict(reference=ref, stages=stages, status=state)
                print('PASS', kind, tests[kind], flush=True)
            except Exception as exc:
                import traceback
                traceback.print_exc(limit=3)
                errors.append((kind, str(exc)[:160]))
    if errors:
        raise SystemExit(errors)
    example['_tests'] = tests
    (OUT / 'examples.json').write_text(json.dumps(example, ensure_ascii=False, indent=2) + '\n', encoding='utf-8')
    print('PASS', len(tests), 'complete requests with verified results')


if __name__ == '__main__':
    with TemporaryDirectory(prefix='pk-tutorial-') as work:
        OUT = Path(work)
        run()
        shutil.copytree(OUT, EXAMPLES, dirs_exist_ok=True)
