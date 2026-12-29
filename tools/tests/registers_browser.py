"""Browser checks for the shared registers and dialogs in a disposable demo site."""
from urllib.parse import parse_qs, urlparse

from playwright.sync_api import expect

from dashboard_scope_browser import demo_site, insert, signed_in, sql
from capture_guide import extra_seed


def register_user(browser, base, account, errors):
    page = signed_in(browser, base, account)
    page.set_default_timeout(6000)
    page.on('pageerror', lambda error: errors.append(str(error)))
    # Reminder polls may finish after the first register has rendered.
    for selector in ['#taskNotificationModal', '#retentionNotificationModal']:
        page.add_locator_handler(page.locator(selector + '.show'),
                                 lambda modal: modal.locator('[data-bs-dismiss]').first.click())
    return page


def open_page(page, base, path):
    assert page.goto(base + path).ok, path
    page.evaluate('document.fonts.ready')


def check_toolbar_switch(page):
    switch = page.locator('.table-toolbar > .document-layout-switch:last-child')
    expect(switch).to_be_visible()
    expect(switch.locator('a')).to_have_text(['Table', 'Folder'])
    expect(page.locator('.document-layout-switch')).to_have_count(1)
    expect(page.locator('.topbar .document-layout-switch, .table-maximize')).to_have_count(0)
    assert switch.evaluate("""s => {
        const toolbar = s.parentElement;
        const end = toolbar.getBoundingClientRect().right - parseFloat(getComputedStyle(toolbar).paddingRight);
        const buttons = Array.from(s.children).map(a => a.getBoundingClientRect());
        return Math.abs(s.getBoundingClientRect().right - end) < 2 &&
            buttons[0].top === buttons[1].top && buttons[0].right <= buttons[1].left;
    }""")


def check_register(page, base, path):
    open_page(page, base, path)
    register = page.locator('.workspace-card.record-register[data-live-table]')
    expect(register).to_have_count(1)
    expect(page.locator('[data-table-clear]')).to_be_hidden()
    for width in (320, 390, 600, 768, 1024, 1248, 1366):
        page.set_viewport_size(dict(width=width, height=760))
        assert register.evaluate("""card => {
            const toolbar = card.querySelector('.table-toolbar').getBoundingClientRect();
            const filters = card.querySelector('.table-filters').getBoundingClientRect();
            return !filters.height || (filters.top >= toolbar.bottom - 1 &&
                Math.abs(filters.width - toolbar.width) < 1);
        }"""), (path, width, 'filters must be below the search toolbar')
        if path.startswith('documents/') or path == 'places/scanned-categories':
            check_toolbar_switch(page)
        if path == 'admin/document-assignments':
            tabs = register.locator('.table-toolbar > .assignments-tabs:last-child')
            expect(tabs.locator('a')).to_have_text(['Hardcopy / Places', 'Softcopy / Categories'])
            assert tabs.evaluate("""nav => {
                const [search, actions] = nav.parentElement.children;
                const a = search.getBoundingClientRect(), b = actions.getBoundingClientRect();
                const c = nav.getBoundingClientRect();
                return (a.right <= b.left || a.bottom <= b.top) &&
                    (b.right <= c.left || b.bottom <= c.top) &&
                    [...nav.children].every(link => link.scrollWidth <= link.clientWidth + 1);
            }"""), ('assignment toolbar overlap', width)
        overflow = page.evaluate("""() => {
            const selectors = 'html, .record-register, .table-responsive, .table-toolbar, .table-toolbar .btn, .table-filters, '
                + '.record-register th, .record-register td, .record-actions-horizontal > :is(button, a), .table-footer';
            return Array.from(document.querySelectorAll(selectors))
                .filter(e => e.clientWidth && e.scrollWidth > e.clientWidth + 1)
                .map(e => [e.tagName, e.className, e.scrollWidth - e.clientWidth]);
        }""")
        assert not overflow, (path, width, overflow)


def check_dialog(page, selector):
    modal = page.locator(selector)
    expect(modal).to_be_visible()
    if selector in ('#viewModal', '#fileHistoryModal'):
        expect(modal.locator('[data-bs-dismiss="modal"]')).to_have_count(1)
        expect(modal.locator('.modal-header .btn-close')).to_be_visible()
    for width, height in [(320, 565), (390, 780), (667, 350), (1366, 768)]:
        page.set_viewport_size(dict(width=width, height=height))
        expect(modal.locator('.modal-content')).to_be_in_viewport(ratio=0.99)
        body = modal.locator('.modal-body')
        assert body.evaluate('e => e.scrollWidth <= e.clientWidth + 1 && e.clientHeight > 80'), (selector, width)
        assert modal.locator('.modal-content').evaluate('e => e.scrollHeight <= e.clientHeight + 1')
        body.evaluate('e => e.scrollTop = e.scrollHeight')
        expect(modal.locator('.modal-footer')).to_be_in_viewport(ratio=0.99)
        body.evaluate('e => e.scrollTop = 0')
    modal.locator('[data-bs-dismiss]').first.click()
    expect(modal).to_be_hidden()


def check_filters(page, base):
    open_page(page, base, 'admin/users?sort=name&dir=desc&limit=25')
    clear = page.locator('[data-table-clear]')
    expect(clear).to_be_hidden()
    page.locator('.table-filters [name=status]').select_option('0')
    expect(clear).to_be_visible()
    assert parse_qs(urlparse(page.url).query)['status'] == ['0']
    clear.click()
    expect(clear).to_be_hidden()
    expect(page.locator('.table-filters [name=status]')).to_have_value('')
    expect(page.locator('#rowLimit')).to_have_value('25')
    expect(page.locator('[aria-sort=descending]')).to_have_text('Full Name')
    page.go_back()
    expect(page.locator('.table-filters [name=status]')).to_have_value('0')
    expect(clear).to_be_visible()
    page.go_forward()
    expect(clear).to_be_hidden()
    print('PASS Inactive filter, Clear, sorting, page size and browser history')


def check_search(page, base, path, cases):
    open_page(page, base, path)
    query = page.locator('#tableFilter [name=q]')
    for term, expected in cases:
        with page.expect_response(lambda r: r.request.headers.get('x-pk-table') == '1') as result:
            query.fill(term)
        assert result.value.ok, (path, term, result.value.status)
        expect(page.locator('[data-live-table]')).not_to_have_attribute('aria-busy', 'true')
        expect(page.locator('[data-table-status]')).to_be_hidden()
        expect(page.locator('tr[data-record-id]')).to_have_count(expected)
    print('PASS', path, 'search by title, action, requester and literal characters')


def check_review(page, base):
    check_register(page, base, 'my-tasks')
    page.set_viewport_size(dict(width=320, height=565))
    page.get_by_role('row').filter(has_text='DEMO-2026-002').get_by_role(
        'button', name='Review request', exact=True).click()
    review = page.locator('#viewModal')
    expect(review.locator('#viewDocumentFootnote')).to_be_hidden()
    expect(review.locator('#viewDocumentStatus')).to_be_visible()
    decisions = review.locator('#viewReviewActions button')
    expect(decisions).to_have_text(['Reject', 'Return', 'Approve'])
    for width in (1366, 600, 390, 320):
        page.set_viewport_size(dict(width=width, height=565))
        expect(review.locator('.modal-footer [data-bs-dismiss]')).to_have_count(0)
        expect(review.locator('.modal-header .btn-close')).to_be_visible()
        # Read one animation frame so modal transitions cannot skew the comparison.
        boxes = decisions.evaluate_all('buttons => buttons.map(b => b.getBoundingClientRect().toJSON())')
        assert all(a['y'] == b['y'] and a['x'] + a['width'] < b['x']
                   for a, b in zip(boxes, boxes[1:])), (width, boxes)
    for decision in ('approved', 'rejected', 'returned'):
        trigger = review.locator(f'[data-decision="{decision}"]')
        expect(trigger).to_be_in_viewport(ratio=1)
        trigger.click()
        prompt = page.locator('#actionModal.show, #confirmModal.show')
        expect(prompt).to_have_count(1)
        prompt.locator('.modal-footer [data-bs-dismiss]').click()
        expect(trigger).to_be_focused()
        expect(page.locator('.modal.show')).to_have_count(1)
    check_dialog(page, '#viewModal')
    print('PASS Review decisions, cancellation and focus restoration')


def check_user_actions(page, base):
    open_page(page, base, 'admin/users')
    expect(page.locator('#viewModal, script[src*="document-view.js"]')).to_have_count(0)
    previews = page.locator('.js-view, [data-row-view], .table-cell-view, [data-bs-target="#viewModal"]')
    expect(previews).to_have_count(0)
    page.locator('#tableFilter [name=q]').fill('Dagum')
    row = page.locator('tr[data-record-id]')
    expect(row).to_have_count(1)
    expect(previews).to_have_count(0)
    row.locator('td[data-column=name]').click()
    expect(page.locator('.modal.show')).to_have_count(0)
    expect(row.get_by_role('button', name='Edit', exact=True)).to_be_visible()
    row.get_by_role('button', name='Deactivate').click()
    expect(page.locator('#confirmModal')).to_be_visible()
    page.locator('#confirmModal .modal-footer [data-bs-dismiss]').click()
    expect(page.locator('#confirmModal')).to_be_hidden()

    insert('assignments', softcopy_id=1, user_id=5, assigned_by=1)
    row.get_by_role('link', name='Assigned Documents').click()
    owner = page.locator('.table-filters [name=owner]')
    assignees = page.locator('td[data-column=assignee]')
    expect(owner).to_have_value('5')
    expect(assignees).to_have_text(['Josephine Dagum', 'Josephine Dagum'])
    page.locator('.assignments-tabs a[href*="domain=softcopy"]').click()
    expect(owner).to_have_value('5')
    expect(assignees).to_have_text(['Josephine Dagum'])
    owner.select_option('1')
    page.wait_for_function("new URL(location.href).searchParams.get('owner') === '1'")
    page.locator('.assignments-tabs a[href*="domain=hardcopy"]').click()
    expect(owner).to_have_value('1')
    expect(assignees).to_have_text(['John Paul Curib'])
    print('PASS User rows have no preview and Assigned Documents keeps the user across both tabs')


def check_editors(page, base):
    page.set_viewport_size(dict(width=390, height=650))
    open_page(page, base, 'admin/users')
    page.locator('tr[data-record-id] .js-edit').first.click()
    modal = page.locator('#editModal')
    expect(modal.locator('.modal-title')).to_have_text('Edit User')
    reset = modal.locator('[name=reset_password]')
    reset.check()
    modal.locator('.modal-footer [data-bs-dismiss]').click()
    page.locator('.table-toolbar .js-edit').click()
    expect(modal.locator('.modal-title')).to_have_text('Add User')
    expect(reset).to_be_hidden()
    expect(reset).to_be_disabled()
    expect(reset).not_to_be_checked()
    expect(modal.locator('[name=id]')).to_have_value('')
    expect(modal.locator('[name=version]')).to_have_value('')
    expect(modal.locator('[data-new-password-note]')).to_be_visible()
    assert modal.locator('.modal-body').evaluate('e => e.scrollTop') == 0
    modal.locator('.modal-footer [data-bs-dismiss]').click()
    open_page(page, base, 'documents/softcopy')
    page.locator('[data-bs-target="#signatoryModal"]').first.click()
    expect(page.locator('#signatoryTitle')).to_have_text('Edit Signatories')
    page.locator('#signatoryModal [data-bs-dismiss]').first.click()
    page.locator('td [data-bs-target="#editModal"]').first.click()
    expect(modal.locator('.modal-title')).to_have_text('Correct Softcopy Details')
    modal.locator('[data-bs-dismiss]').first.click()
    print('PASS Edit and add user, password reset isolation and document editor titles')


def check_permissions(page, base):
    page.set_viewport_size(dict(width=390, height=720))
    open_page(page, base, 'admin/roles?q=Register&limit=25&sort=name&dir=desc')
    page.locator('.table-toolbar .js-edit').click()
    page.locator('#roleName').fill('Register test role')
    search = page.locator('#permissionSearch')
    group = page.locator('.permission-group').first
    search.fill(group.locator('legend').inner_text())
    search.press('Enter')
    expect(page.locator('#confirmModal')).to_be_hidden()
    permission = group.locator('input').first
    permission.check()
    selected = permission.input_value()
    search.fill('no matching module')
    expect(page.locator('#permissionEmpty')).to_be_visible()
    expect(page.locator('#permissionCount')).to_contain_text('1 selected')
    expect(permission).to_be_hidden()
    save = page.locator('#editForm button[type=submit]')
    save.click()
    page.locator('#confirmModal .modal-footer [data-bs-dismiss]').click()
    expect(save).to_be_focused()
    expect(search).to_have_value('no matching module')
    expect(permission).to_be_checked()
    save.click()
    with page.expect_navigation():
        page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertMessage')).to_contain_text('Changes saved.')
    page.locator('#appAlertModal .btn-primary').click()
    expect(page.locator('#tableFilter [name=q]')).to_have_value('Register')
    expect(page.locator('#rowLimit')).to_have_value('25')
    expect(page.locator('[aria-sort=descending]')).to_have_text('Role')
    page.locator('tr[data-record-id]').filter(has_text='Register test role').locator('.js-edit').click()
    expect(search).to_have_value('')
    expect(page.locator('#permissionGroups input:checked')).to_have_count(1)
    expect(page.locator('#permissionGroups input:checked')).to_have_value(selected)
    page.locator('#editModal .modal-footer [data-bs-dismiss]').click()
    print('PASS Role filtering, confirmation cancellation and persisted permissions')


def check_categories(page, base):
    root_id = insert('scanned_categories', name='Alpha', created_by=2, approved_by=2)
    insert('scanned_categories', name='Zeta', created_by=2, approved_by=2)
    insert('scanned_categories', name='Nested', parent_id=root_id, created_by=2, approved_by=2)
    sql(f"UPDATE scanned_categories SET updated_at='2030-01-01 00:00:00' WHERE id={root_id}")
    open_page(page, base, 'places/scanned-categories?layout=folder&limit=25')
    nav = page.locator('.place-navigation')
    for width in (320, 390, 768, 1024, 1366):
        page.set_viewport_size(dict(width=width, height=740))
        assert nav.evaluate('e => e.scrollWidth <= e.clientWidth')
        expect(nav.locator('[aria-current=page]')).to_be_in_viewport(ratio=1)
    roots = page.locator('.doc-tree-root > .doc-tree-node > details > summary strong')
    expect(roots.first).to_have_text('Alpha')
    page.locator('.doc-folder-sort a').last.click()
    expect(roots.first).to_have_text('Zeta')
    page.locator('.doc-folder-sort a').first.click()
    expect(roots.first).to_have_text('Alpha')
    page.locator('[data-tree-action=expand]').click()
    page.locator(f'[data-folder-key="category:{root_id}"] > details > ul > .doc-tree-view-folder a').click()
    expect(roots).to_have_count(1)
    expect(page.locator('.doc-tree-file')).to_have_count(2)
    expect(page.locator('.table-footer')).to_contain_text('of 2 records')
    page.locator('[data-tree-action=expand]').click()
    expect(page.locator('.doc-tree-file-name')).to_have_count(2)
    expect(page.locator('.doc-tree-file .js-view, #viewModal')).to_have_count(0)
    page.locator('.doc-tree-file .js-edit').first.click()
    expect(page.locator('#editModal')).to_be_visible()
    page.locator('#editModal .btn-close').click()
    expect(page.locator('#editModal')).to_be_hidden()
    page.locator('.doc-folder-breadcrumb a').first.click()
    expect(roots).to_have_count(3)
    expect(page.locator('#rowLimit')).to_have_value('25')
    print('PASS Master Data navigation, folder sorting, branch totals, edit and breadcrumbs')


def check_assignments(page, base):
    def check_rows():
        register = page.locator('.assignments-register')
        expect(page.locator('#viewModal')).to_have_count(0)
        expect(register.locator('thead th')).to_have_text(['Document', 'Assigned To', 'Updated'])
        expect(register.locator('tbody tr').first.locator('td')).to_have_count(3)
        expect(register.locator('[data-row-view], .table-cell-view, .table-actions, tbody button, '
                                'tbody [role=button], tbody [tabindex]')).to_have_count(0)
        register.locator('td[data-column=title]').first.click()
        expect(page.locator('.modal.show')).to_have_count(0)
        expect(register.locator('.table-toolbar #newAssignment')).to_be_visible()
        expect(register.locator('.table-toolbar #newBulkAssignment')).to_be_visible()
        expect(page.locator('#bulkAssignmentModal')).to_be_hidden()

    def check_bulk(scope, user):
        expected_tab = 'Hardcopy / Places' if scope == 'location' else 'Softcopy / Categories'
        expect(page.locator('.assignments-tabs [aria-current=page]')).to_have_text(expected_tab)
        page.locator('#newBulkAssignment').click()
        modal = page.locator('#bulkAssignmentModal')
        expect(modal.locator('.modal-title')).to_have_text('Assign by ' + scope.title())
        expect(modal.locator('form')).to_have_attribute('action', base + 'admin/document-assignments/' + scope)
        expect(modal.locator('#bulkAssignmentUser-search')).to_have_value(user)
        field = modal.locator(f'[name={scope}_id]')
        selected = field.select_option(index=1, force=True)
        if not user:
            modal.locator('[name=recipient_id]').select_option(index=1, force=True)
        save = modal.locator('button[type=submit]')
        save.click()
        expect(page.locator('#confirmMessage')).to_contain_text(scope)
        page.locator('#confirmModal .modal-footer [data-bs-dismiss]').click()
        expect(save).to_be_focused()
        expect(field).to_have_value(selected[0])
        modal.locator('.btn-close').click()
        expect(modal).to_be_hidden()

    open_page(page, base, 'admin/document-assignments')
    check_rows()
    page.locator('#tableFilter [name=q]').fill('Inspection')
    expect(page.locator('tr[data-record-id]')).to_have_count(1)
    page.locator('.table-filters [name=owner]').select_option(label='John Paul Curib')
    page.wait_for_function("new URL(location.href).searchParams.get('owner') === '1'")
    check_rows()
    check_bulk('location', 'John Paul Curib')
    page.locator('#newAssignment').click()
    expect(page.locator('#assignmentUser-search')).to_have_value('John Paul Curib')
    expect(page.locator('#assignmentHardcopy option')).to_have_text([
        'Choose hardcopy from this folder', 'Sample Inspection Record',
    ])
    page.locator('#assignmentModal .modal-footer [data-bs-dismiss]').click()
    page.locator('[data-table-clear]').click()
    expect(page.locator('[data-table-clear]')).to_be_hidden()
    page.locator('#newAssignment').click()
    expect(page.locator('#assignmentUser-search')).to_have_value('')
    assert page.locator('#assignmentHardcopy option').count() > 2
    page.locator('#assignmentModal .modal-footer [data-bs-dismiss]').click()
    insert('assignments', softcopy_id=1, user_id=1, assigned_by=1)
    page.locator('.assignments-tabs a[href$="domain=softcopy"]').click()
    check_rows()
    check_bulk('category', '')
    page.locator('#tableFilter [name=q]').fill('no matching assignment')
    expect(page.locator('.assignments-register td[colspan]')).to_have_attribute('colspan', '3')
    print('PASS Assignment rows have no viewer or actions and assignment choices follow live filters')


def check_early_search(page, base):
    # Hold the deferred script until the user has already typed into the register.
    pending = []
    pattern = '**/assets/js/live-table.js*'
    page.route(pattern, lambda route: pending.append(route))
    try:
        with page.expect_request(pattern):
            page.goto(base + 'my-requests', wait_until='commit')
        page.locator('#tableFilter [name=q]').fill('DEMO-2026-001')
        assert not page.locator('[data-live-table]').get_attribute('data-live-ready')
    finally:
        for request in pending:
            request.continue_()
        page.unroute(pattern)
    expect(page.locator('tr[data-record-id]')).to_have_count(1)
    expect(page.locator('tr[data-record-id]')).to_contain_text('DEMO-2026-001')
    print('PASS Search entered before live filters finish loading')

    pending.clear()
    page.route(pattern, lambda route: pending.append(route))
    try:
        with page.expect_request(pattern):
            page.goto(base + 'admin/document-assignments?owner=5', wait_until='commit')
        page.locator('.table-filters [name=owner]').select_option('1')
        assert not page.locator('[data-live-table]').get_attribute('data-live-ready')
    finally:
        for request in pending:
            request.continue_()
        page.unroute(pattern)
    expect(page.locator('td[data-column=assignee]')).to_have_text(['John Paul Curib'])
    expect(page.locator('#newBulkAssignment')).to_have_attribute('data-record', '{"recipient_id":1}')
    print('PASS Assignment filter changed before live filters finish loading')


def check_hardcopy_space(page, base):
    # Use enough rows to exercise pagination across both layouts.
    for n in range(14):
        insert('hardcopy_documents', title=f'Sample Quality Record {n}', sequence_number=f'QC-{n:04d}',
               area_id=1, specific_id=1, location_id=1, holder_id=1, created_by=1,
               creation_source='direct', creation_reason='Synthetic table layout example')
    open_page(page, base, 'documents/hardcopy?layout=table&limit=25')
    table = page.locator('.hardcopy-table')
    for width in (320, 390, 768, 1024, 1366):
        page.set_viewport_size(dict(width=width, height=768))
        expect(table.locator('td[data-column="holder_name"]').first).to_be_visible()
        expect(table.locator('td[data-column="location_name"]').first).to_be_visible()
        if width >= 768:
            expect(table.locator('thead th:visible')).to_have_count(6)
    title = table.locator('th[data-column="title"]')
    sequence = table.locator('th[data-column="sequence_number"]')
    assert title.bounding_box()['width'] > 2 * sequence.bounding_box()['width']
    expect(table.locator('tbody tr').nth(9)).to_be_in_viewport(ratio=0.99)

    table.locator('.table-filters [name=status]').select_option('active')
    expect(table.locator('[data-table-clear]')).to_be_visible()
    table.locator('tbody .js-edit').last.click()
    editor = page.locator('#editModal')
    expect(editor).to_be_visible()
    page.keyboard.press('Escape')
    expect(editor).to_be_visible()
    editor.locator('[data-bs-dismiss]').first.click()
    expect(editor).to_be_hidden()
    open_page(page, base, 'documents/hardcopy?layout=table&status=active&limit=10&page=2&sort=title&dir=asc')
    page.set_viewport_size(dict(width=390, height=760))
    table = page.locator('.document-register-listing')
    switch = page.locator('.table-toolbar .document-layout-switch')
    input_handle = page.locator('#tableFilter [name=q]').element_handle()
    ids = table.locator('tr[data-record-id]').evaluate_all('rows => rows.map(row => row.dataset.recordId)')
    assert ids
    for layout in ('folder', 'table'):
        switch.locator(f'[data-layout-choice={layout}]').click()
        expect(table).to_have_attribute('data-layout', layout)
        check_toolbar_switch(page)
        expect(switch.locator('[aria-current=page]')).to_have_attribute('data-layout-choice', layout)
        expect(page.locator('.table-filters [name=status]')).to_have_value('active')
        expect(page.locator('#rowLimit')).to_have_value('10')
        expect(table.locator('[data-table-results]')).to_have_attribute('data-page', '2')
        assert input_handle.evaluate('input => input.isConnected')
        params = parse_qs(urlparse(page.url).query)
        assert params['layout'] == [layout] and params['sort'] == ['title'] and params['dir'] == ['asc']
    assert ids == table.locator('tr[data-record-id]').evaluate_all('rows => rows.map(row => row.dataset.recordId)')
    page.go_back()
    expect(table).to_have_attribute('data-layout', 'folder')
    page.go_forward()
    expect(table).to_have_attribute('data-layout', 'table')
    print('PASS Hardcopy space, dialog Escape and in-place Table/Folder switching with filters, sort, page and history')


def main():
    with demo_site() as (browser, base):
        extra_seed()
        errors = []
        page = register_user(browser, base, 'admin', errors)
        check_filters(page, base)
        check_search(page, base, 'my-requests', [
            ('revised procedure', 1), ('Sample Quality Procedure', 2), ('Template for Revision', 2),
            ('Create Softcopy', 1), ('Josephine Dagum', 0), ('DEMO-2026-002', 0), ('%', 0), ("O'Neil", 0),
        ])
        check_editors(page, base)
        check_permissions(page, base)
        check_categories(page, base)
        check_assignments(page, base)
        check_user_actions(page, base)
        check_early_search(page, base)
        registers = [
            'my-requests', 'admin/users', 'admin/roles', 'documents/hardcopy', 'documents/softcopy',
            'documents/external', 'documents/scanned', 'admin/document-assignments', 'places/area',
            'places/specific', 'places/asset', 'places/location', 'places/softcopy-categories',
            'places/external-categories', 'places/scanned-categories', 'admin/backups', 'admin/workflows', 'admin/audit',
        ]
        for path in registers:
            check_register(page, base, path)
            if page.locator('.table-toolbar [data-bs-target="#editModal"]').count():
                page.locator('.table-toolbar [data-bs-target="#editModal"]').click()
                if path == 'my-requests':
                    page.locator('#requestActionPicker').select_option('softcopy_create')
                check_dialog(page, '#editModal')
            for selector in ['#signatoryModal', '#assignmentModal', '#backupRestoreModal', '#viewModal']:
                trigger = page.locator(f'[data-bs-target="{selector}"]:visible').first
                if trigger.count():
                    trigger.click()
                    check_dialog(page, selector)
            print('PASS', path)
        leader = register_user(browser, base, 'leader', errors)
        leader.emulate_media(reduced_motion='no-preference')
        check_review(leader, base)
        check_search(leader, base, 'my-tasks', [
            ('Josephine Dagum', 2), ('Physical Transfer Handoff', 2), ('revised procedure', 1),
            ('Create Softcopy Document', 1), ('Template for Revision', 0), ('%', 0),
        ])
        check_hardcopy_space(page, base)
        assert not errors, errors


if __name__ == '__main__':
    main()
