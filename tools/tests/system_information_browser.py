"""System information and activity regression checks in a disposable, synthetic site."""
import os
from pathlib import Path

import pymupdf
from playwright.sync_api import expect

from dashboard_scope_browser import demo_site, signed_in, sql
from revision_template_browser import post


def capture(page, name):
    output = os.environ.get('PK_TEST_SCREENSHOTS')
    if output:
        page.screenshot(path=str(Path(output) / (name + '.png')), animations='disabled', full_page=True)


def pdf(title, compressed=False):
    with pymupdf.open() as document:
        document.new_page().insert_text((72, 72), title, fontsize=24)
        return {'name': title + '.pdf', 'mimeType': 'application/pdf',
                'buffer': document.tobytes(use_objstms=int(compressed))}


def check_reader_fit(page):
    page.wait_for_function("""() => {
        const frame = document.querySelector('#info-reader .pv-stage')?.getBoundingClientRect();
        const sheet = document.querySelector('#info-reader canvas')?.getBoundingClientRect();
        return frame && sheet && Math.abs(sheet.left - frame.left - 12) < 1
            && Math.abs(frame.right - sheet.right - 12) < 1;
    }""", timeout=4000)


def publish(page, section, values=None, upload=None, remove=False, contact_id='new'):
    trigger = f'[data-bs-target="#edit-{section}"]'
    if section == 'contact':
        trigger += f'[data-contact-id="{contact_id}"]'
    page.locator(trigger).click()
    modal = page.locator('#edit-' + section)
    for field, value in (values or {}).items():
        modal.locator(f'[name="{field}"]').fill(value)
    if upload:
        modal.locator('input[type=file]').set_input_files(upload)
    modal.locator('[name=remove]' if remove else 'button.btn-primary').click()
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertMessage')).to_contain_text('updated.')
    page.locator('#appAlertModal .btn-primary').click()
    expect(page.locator('#appAlertModal')).to_be_hidden()


def check_information(browser, base, admin):
    url = base + 'system-information'
    manage = base + 'admin/system-information'
    guide_url = url + '/user-guide/pdf'
    guest = browser.new_context(service_workers='block')
    for path in [url, url + '/about', guide_url, manage]:
        response = guest.request.get(path, max_redirects=0)
        assert response.status in (302, 303, 307) and response.headers['location'] == base + 'login', response.status
    login = guest.new_page()
    login.goto(base + 'login')
    expect(login.locator('.login-contact .info-empty')).to_be_visible()
    menu = admin.locator('#appSidebar .side-section')
    menu.locator('summary').click()
    expect(menu.locator('a')).to_have_text(['Contact Us', 'About Us', 'User Guide', 'DFD (Data Flow Diagram)'])
    menu.get_by_role('link', name='Contact Us').click()
    expect(admin).to_have_url(url + '/contact')
    expect(admin.locator('h1')).to_have_text('Contact Us')
    expect(admin.locator('.info-empty')).to_be_visible()
    expect(admin.locator('[id^="edit-"]')).to_have_count(0)
    admin.locator('#appSidebar a[href$="admin/system-information"]').click()
    expect(admin.locator('h1')).to_have_text('Manage System Information')
    expect(admin.locator('#appSidebar [aria-current=page]')).to_have_text('Manage System Information')
    assert admin.request.get(guide_url).status == 404
    publish(admin, 'contact', {'contact_name': 'Records Office', 'email': 'records@example.org',
                               'phone': '555-0110', 'address': 'Main building, ground floor',
                               'office_hours': 'Monday to Friday, 8 am to 5 pm'})
    login.reload()
    expect(login.locator('.login-contact a[href="tel:5550110"]')).to_have_text('555-0110')
    publish(admin, 'contact', {'phone': '555-0111'}, contact_id=1)
    publish(admin, 'about', {'organization_name': 'Sample Cooperative',
                             'overview': 'Our records team maintains the document register.',
                             'organizational_structure': 'General Manager\n    Document Control\n    Operations'})
    guide = pdf('Guide')
    dfd = pdf('Data Flow', compressed=True)
    for key, file in [('user-guide', guide), ('dfd', dfd)]:
        publish(admin, key, upload=file)
        response = admin.request.get(url + '/' + key + '/pdf')
        assert response.ok and response.body() == file['buffer']
        assert response.headers['content-type'].startswith('application/pdf')
        assert 'no-store' in response.headers['cache-control']
    capture(admin, 'system-info-admin')
    print('PASS signed-in publication, contact edits, organization structure and both PDF uploads')

    login.reload()
    contact = login.locator('.login-card form + .login-contact')
    expect(contact.locator('h3')).to_have_text('Contact Us')
    expect(contact.locator('dd')).to_have_text(['Records Office', 'records@example.org', '555-0111',
                                               'Monday to Friday, 8 am to 5 pm', 'Main building, ground floor'])
    expect(contact.locator('a[href="mailto:records@example.org"]')).to_be_visible()
    expect(contact.locator('a[href="tel:5550111"]')).to_be_visible()
    expect(contact.locator('button,form,input,textarea,select')).to_have_count(0)
    expect(login.locator('#org-data,[data-info-pdf],[id^="edit-"]')).to_have_count(0)
    for private in ['Sample Cooperative','General Manager','Guide.pdf','Data Flow.pdf']:
        assert private not in login.content()
    for width, height in [(1366,768), (390,844)]:
        login.set_viewport_size({'width':width, 'height':height})
        login.evaluate('document.fonts.ready')
        button = login.locator('.login-submit').bounding_box()
        details = contact.bounding_box()
        assert details['y'] >= button['y'] + button['height']
        assert details['y'] + details['height'] <= height
        if width >= 992:
            assert login.evaluate('document.documentElement.scrollHeight <= innerHeight')
        assert login.evaluate('document.documentElement.scrollWidth <= innerWidth')
        capture(login, 'login-contact-' + str(width))
    guest.close()
    print('PASS public contact details below Sign In, updated links, private sections excluded and mobile layout')

    # Delegating general settings access must not confer publishing rights.
    sql("""INSERT IGNORE INTO role_permissions (role_id, permission_id)
           SELECT 5, id FROM permissions WHERE module_key='settings' AND action_key='edit'""")
    staff = signed_in(browser, base, 'staff')
    staff_errors = []
    staff.on('pageerror', lambda error: staff_errors.append(str(error)))
    staff.goto(url)
    expect(staff).to_have_url(url + '/contact')
    expect(staff.locator('#appSidebar [aria-current=page]')).to_have_text('Contact Us')
    expect(staff.locator('.topbar-module')).to_have_text('System Information')
    expect(staff.locator('.info-fields a[href^="mailto:"]')).to_have_text('records@example.org')
    expect(staff.locator('.system-info')).to_contain_text('555-0111')
    expect(staff.locator('.system-info')).not_to_contain_text('General Manager')
    expect(staff.locator('.system-info button')).to_have_count(0)
    expect(staff.locator('#appSidebar a[href$="admin/system-information"]')).to_have_count(0)
    assert staff.request.get(manage).status == 403
    assert staff.request.get(base + 'admin/audit').status == 403
    assert staff.request.get(url + '/unknown').status == 404
    capture(staff, 'system-info-contact')
    menu = staff.locator('#appSidebar .side-section')
    menu.get_by_role('link', name='About Us').click()
    expect(staff).to_have_url(url + '/about')
    expect(staff.locator('h1')).to_have_text('About Us')
    expect(staff.locator('.system-info')).to_contain_text('General Manager')
    expect(staff.locator('.system-info')).not_to_contain_text('555-0111')
    expect(staff.locator('[id^="edit-"]')).to_have_count(0)
    staff.set_viewport_size({'width': 390, 'height': 844})
    capture(staff, 'system-info-mobile')
    opened = []
    staff.on('request', lambda request: opened.append(request.url) if request.url.endswith('/pdf') else None)
    for key, title in [('user-guide', 'User Guide'), ('dfd', 'DFD (Data Flow Diagram)')]:
        staff.locator('#sidebarToggle').click()
        menu.get_by_role('link', name=title).click()
        staff.wait_for_url(url + '/' + key, wait_until='load')
        expect(staff.locator('h1')).to_have_text(title)
        expect(menu.locator('[aria-current=page]')).to_have_text(title)
        expect(staff.locator('[id^="edit-"], input[name=pdf], form[action*="system-information"]')).to_have_count(0)
        expect(staff.locator('a[data-info-pdf]')).to_have_count(1)
        staff.evaluate('document.fonts.ready')
        reader = staff.locator('#info-reader .pv')
        expect(reader.locator('.pv-page canvas')).to_be_visible(timeout=10000)
        expect(reader.locator('.pv-close')).to_be_hidden()
        expect(reader).to_have_attribute('role', 'region')
        capture(staff, 'system-info-' + key)
        check_reader_fit(staff)
        assert staff.evaluate('document.documentElement.scrollWidth <= innerWidth')
        staff.locator(f'a[href$="/{key}/pdf"]').click()
        expect(staff.locator('.pv[role=dialog] .pv-page canvas')).to_be_visible()
        staff.locator('.pv-close').click()
        expect(reader.locator('.pv-page canvas')).to_be_visible()
        check_reader_fit(staff)
        assert opened.count(url + '/' + key + '/pdf') == 1
    assert not staff_errors, staff_errors
    post(staff, url + '/contact/save', statuses=(404,), version=3, phone='555-9999')
    post(staff, manage + '/contact/save', statuses=(403,), version=3, phone='555-9999')
    post(staff, manage + '/about/save', statuses=(403,), version=2, overview='Rejected')
    post(staff, manage + '/user-guide/save', statuses=(403,), version=2, remove=1)
    post(staff, manage + '/dfd/save', statuses=(403,), version=2, files={'pdf': guide})
    assert staff.request.get(guide_url).body() == guide['buffer']
    print('PASS four read-only sidebar pages, mobile PDF viewing and Administrator-only changes')

    post(admin, manage + '/contact/save', version=2, phone='555-0000')
    post(admin, manage + '/contact/save', version=3, email='bad@')
    assert sql("SELECT version FROM settings WHERE setting_key='system_information.contact'") == '3'
    for bad in [dict(guide, name='wrong.txt'), dict(guide, buffer=b'%PDF-1.4\ninvalid\n%%EOF')]:
        post(admin, manage + '/user-guide/save', version=2, files={'pdf': bad})
        admin.goto(manage)
        expect(admin.locator('#appAlertMessage')).to_contain_text('PDF')
        admin.locator('#appAlertModal .btn-primary').click()
        assert staff.request.get(guide_url).body() == guide['buffer']
    assert sql("SELECT COUNT(*) FROM files WHERE domain='system'") == '2'
    assert admin.request.get(url + '/about/pdf').status == 404
    revised = pdf('Guide revision')
    publish(admin, 'user-guide', upload=revised)
    assert staff.request.get(guide_url).body() == revised['buffer']
    assert staff.request.get(url + '/dfd/pdf').body() == dfd['buffer']
    admin.locator('.info-row a[href$="/user-guide"]').click()
    expect(admin.locator('#info-reader .pv-page canvas')).to_be_visible(timeout=10000)
    expect(admin.locator('.info-description')).to_contain_text('Guide revision.pdf')
    capture(admin, 'system-info-guide-desktop')
    check_reader_fit(admin)
    admin.go_back()
    publish(admin, 'user-guide', remove=True)
    assert staff.request.get(guide_url).status == 404
    staff.goto(url + '/user-guide')
    expect(staff.locator('.info-empty')).to_have_text('No PDF has been published.')
    expect(staff.locator('[data-info-pdf]')).to_have_count(0)
    assert sql("SELECT COUNT(*) FROM files WHERE domain='system' AND status='approved'") == '1'
    print('PASS invalid content and stale saves rejected, independent replacement and removal')


def check_contacts(browser, base, admin):
    manage = base + 'admin/system-information'
    save = manage + '/contact/save'
    version = "SELECT version FROM settings WHERE setting_key='system_information.contact'"
    # A site upgraded with the original flat setting must retain its published contact.
    sql("""UPDATE settings SET value=JSON_OBJECT('contact_name','Records Office',
           'email','records@example.org','phone','555-0111','office_hours','Monday to Friday, 8 am to 5 pm',
           'address','Main building, ground floor'), version=4 WHERE setting_key='system_information.contact'""")
    admin.goto(manage)
    directory = admin.locator('.contact-directory li')
    expect(directory).to_have_count(1)
    expect(directory).to_contain_text('Records Office')
    second = {'contact_name': 'Reception & Visitor Desk', 'email': 'desk@example.org', 'phone': '555-0111'}
    publish(admin, 'contact', second)
    expect(directory).to_have_count(2)
    publish(admin, 'contact', {'phone': '555-0123'}, contact_id=2)
    expect(directory.first).to_contain_text('555-0111')
    expect(directory.last).to_contain_text('555-0123')
    assert sql(version) == '6'
    capture(admin, 'contacts-directory')
    admin.goto(base + 'admin/audit?q=system-information%2Fcontact%2Fsave&status=success')
    admin.locator('tr[data-record-id] .js-view').first.click()
    changes = admin.locator('#viewModal .activity-changes')
    expect(changes).to_contain_text('Contact #2')
    expect(changes.locator('tbody td')).to_have_text(['555-0111', '555-0123'])

    staff = signed_in(browser, base, 'staff')
    staff.goto(base + 'system-information/contact')
    entries = staff.locator('.info-contact')
    expect(entries).to_have_count(2)
    expect(entries.first.locator('dd')).to_have_text(['Records Office', 'records@example.org', '555-0111',
                                                      'Monday to Friday, 8 am to 5 pm', 'Main building, ground floor'])
    expect(entries.last.locator('dd')).to_have_text([second['contact_name'], second['email'], '555-0123'])
    expect(staff.locator('.system-info form, .system-info button, [data-contact-id]')).to_have_count(0)
    post(staff, save, statuses=(403,), version=6, contact_id='new', phone='555-0129')
    post(staff, save, statuses=(403,), version=6, contact_id=2, remove=1)
    login = browser.new_page(service_workers='block', reduced_motion='reduce')
    login.goto(base + 'login')
    contact = login.locator('.login-card form + .login-contact')
    expect(contact.locator('input, form, textarea, select, [data-contact-id]')).to_have_count(0)
    for width, height in [(1366, 768), (390, 844), (320, 680)]:
        size = {'width': width, 'height': height}
        staff.set_viewport_size(size)
        login.set_viewport_size(size)
        login.evaluate('document.fonts.ready')
        button = login.locator('.login-submit').bounding_box()
        details = contact.bounding_box()
        assert details['y'] >= button['y'] + button['height'] and details['height'] <= 150
        expect(contact.locator('.info-contact:visible')).to_have_count(1)
        expect(contact.get_by_text('Records Office')).to_be_visible()
        capture(login, 'login-contacts-' + str(width))
        capture(staff, 'staff-contacts-' + str(width))
        contact.get_by_role('button', name='Next contact').click()
        expect(contact.locator('.login-contact-nav span')).to_have_text('2 / 2')
        expect(contact.locator('a[href="tel:5550123"]')).to_be_visible()
        expect(contact.locator('a[href="mailto:desk@example.org"]')).to_be_visible()
        expect(contact.get_by_text('Records Office')).to_be_hidden()
        assert login.locator('.login-submit').bounding_box() == button
        contact.get_by_role('button', name='Previous contact').click()
        for page in [staff, login]:
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    print('PASS upgrade from one contact, independent edits, logged comparison, read-only cards and compact login paging')

    admin.goto(manage)
    admin.set_viewport_size({'width': 390, 'height': 844})
    admin.locator('[data-contact-id="2"]').click()
    editor = admin.locator('#edit-contact')
    expect(editor.locator('[name=contact_name]')).to_have_value(second['contact_name'])
    editor.locator('[name=remove]').click()
    expect(admin.locator('#confirmMessage')).to_contain_text(second['contact_name'])
    admin.locator('#confirmModal .btn-light').click()
    expect(editor.locator('[name=contact_id]')).to_have_value('2')
    editor.locator('.btn-close').click()
    expect(editor).to_be_hidden()
    publish(admin, 'contact', remove=True, contact_id=2)
    login.reload()
    expect(contact.locator('.login-contact-nav')).to_have_count(0)
    expect(contact.locator('.info-contact')).to_have_count(1)
    expect(contact).to_contain_text('Records Office')
    publish(admin, 'contact', second)
    expect(admin.locator('[data-contact-id="3"]')).to_be_visible()
    assert sql(version) == '8'
    for invalid in [dict(contact_id='new', **second), dict(contact_id='new', email='bad@'),
                    dict(contact_id='new', phone=' '), dict(contact_id=2, remove=1),
                    dict(contact_id='new', remove=1), dict(phone='555-0199')]:
        post(admin, save, version=8, **invalid)
    post(admin, save, version=7, contact_id=1, remove=1)
    assert sql(version) == '8'
    print('PASS admin-only removal and cancellation, stable contact IDs, duplicate, invalid and stale updates rejected')
    login.close()
    staff.context.close()


def check_request_notes(page, base):
    page.goto(base + 'my-requests')
    page.get_by_role('button', name='New Request').click()
    modal = page.locator('#editModal')
    picker = modal.locator('#requestActionPicker')
    actions = picker.locator('option').evaluate_all('items => items.map(i => i.value).filter(Boolean)')
    assert actions
    for theme, color in [('light', 'rgb(190, 32, 38)'), ('dark', 'rgb(255, 133, 133)')]:
        page.emulate_media(color_scheme=theme)
        expect(page.locator('html')).to_have_attribute('data-theme', theme)
        for action in actions:
            picker.select_option(action)
            form = modal.locator('form[data-request-form]:visible')
            expect(form).to_have_count(1)
            errors = form.evaluate(r"""(form, red) => {
                const texts = document.createTreeWalker(form, NodeFilter.SHOW_TEXT);
                const errors = [];
                for (let text; (text = texts.nextNode());) {
                    const parent = text.parentElement;
                    if (!parent.getClientRects().length || parent.closest('select, textarea')) continue;
                    const note = /\([^()]+\)/.test(text.data);
                    const colored = getComputedStyle(parent).color === red;
                    if (note !== colored || (colored && !/^\s*\([^()]+\)\s*$/.test(text.data)))
                        errors.push(text.data);
                }
                return errors;
            }""", color)
            assert not errors, (theme, action, errors)
        picker.select_option('scanned_create')
        expect(modal.locator('label[for=scanDescription]')).to_have_text('Document Description (optional)')
        expect(modal.locator('label[for=scanDescription] span')).to_have_css('color', color)
        modal.locator('#scanDescription').fill('Read (before signing)')
        expect(modal.locator('#scanDescription')).to_have_value('Read (before signing)')
        capture(page, 'request-notes-' + theme)
    page.emulate_media(color_scheme='light')
    page.goto(base + 'my-requests?q=DEMO-TEMPLATE-002')
    page.locator('tr[data-record-id] .js-view').first.click()
    note = page.locator('#viewModal .request-note').filter(has_text='(Philippine time)')
    expect(note).to_have_css('color', 'rgb(190, 32, 38)')
    page.goto(base + 'my-tasks')
    expect(page.locator('#actionModal [data-template-copy] .request-note')).to_have_text(['(.docx)', '(.xlsx)', '(.txt)'])
    expect(page.locator('#actionRemarkFields .optional-label')).to_have_css('color', 'rgb(190, 32, 38)')
    page.goto(base + 'documents/hardcopy')
    expect(page.locator('#editModal .optional-label').first).not_to_have_css('color', 'rgb(190, 32, 38)')
    print(f'PASS red notes across {len(actions)} request actions in both themes, request details and review labels')


def check_registers(page, base):
    sql("UPDATE hardcopy_documents SET sequence_number='A01' WHERE id=1")
    page.goto(base + 'documents/hardcopy')
    expect(page.locator('thead th').first).to_have_text('Sequence')
    row = page.locator('tr[data-record-id="1"]')
    expect(row.locator('td').first).to_have_text('A01')
    expect(page.locator('select[form=tableFilter][name=status] option:checked')).to_have_text('Status (All)')
    row.locator('.js-view').click()
    modal = page.locator('#viewModal')
    expect(modal).to_be_visible()
    expect(modal.get_by_text('Sample Inspection Record', exact=True)).to_have_count(1)
    expect(modal.get_by_text('Active', exact=True)).to_have_count(1)
    number = modal.locator('.modal-header #viewDocumentNumber')
    expect(number.locator('.doc-modal-number-label')).to_have_text('Sequence No.')
    expect(number.locator('.doc-modal-number-value')).to_have_text('A01')
    expect(modal.locator('.modal-body').get_by_text('Sequence', exact=True)).to_have_count(0)
    expect(modal.get_by_text('A01', exact=True)).to_have_count(1)
    capture(page, 'hardcopy-view')
    modal.locator('.btn-close').click()
    expect(modal).to_be_hidden()
    page.locator('tr[data-record-id="2"] td[data-column="title"]').click()
    expect(number.locator('.doc-modal-number-value')).to_have_text('Not specified')
    expect(modal.get_by_text('A01', exact=True)).to_have_count(0)
    sql("UPDATE areas SET active=0 WHERE id=1")
    page.goto(base + 'places/specific')
    page.locator('tr[data-record-id="1"] .js-edit').click()
    expect(page.get_by_role('combobox', name='Area Name')).to_have_value('Sample Office (Inactive)')
    expect(page.locator('#f-area_id option[value="1"]')).to_be_disabled()
    post(page, base + 'places/specific/save', name='Invalid area', area_id=1)
    sql("UPDATE areas SET active=1 WHERE id=1")
    post(page, base + 'places/specific/save', name='Invalid area', area_id='1incorrect')
    assert sql("SELECT COUNT(*) FROM specifics WHERE name='Invalid area'") == '0'
    page.goto(base + 'places/specific')
    expect(page.locator('#appAlertMessage')).to_contain_text('Choose an area')
    page.locator('#appAlertModal .btn-primary').click()
    page.locator('tr[data-record-id="1"] .js-edit').click()
    expect(page.get_by_role('combobox', name='Area Name')).to_have_value('Sample Office')
    expect(page.locator('#f-area_id')).to_have_value('1')
    capture(page, 'specific-area')
    page.locator('#f-name').fill('Records Desk')
    page.locator('#editModal [type=submit]').click()
    page.locator('#confirmProceed').click()
    expect(page.locator('#appAlertMessage')).to_contain_text('Record saved')
    assert sql('SELECT name FROM specifics WHERE id=1') == 'Records Desk'
    page.goto(base + 'places/location')
    page.locator('tr[data-record-id="1"] .js-view').click()
    expect(modal.get_by_text('Records Cabinet A', exact=True)).to_have_count(1)
    expect(modal.get_by_text('Active', exact=True)).to_have_count(1)
    sql("UPDATE requests SET type='softcopy_revise',softcopy_id=1 WHERE id=1")
    page.goto(base + 'my-requests?q=DEMO-2026-001')
    page.locator('tr[data-record-id="1"] .js-view').click()
    expect(modal.get_by_text('Sample Revised Procedure', exact=True)).to_have_count(1)
    expect(modal.get_by_text('Sample Quality Procedure', exact=True)).to_have_count(1)
    print('PASS Sequence, singular Status, area name and unique document, place and request fields')


def check_activity(page, base):
    page.goto(base + 'admin/audit?q=places%2Fspecific%2Fsave&status=success')
    expect(page.locator('#appSidebar [aria-current=page]')).to_have_text('Activity Logs')
    row = page.locator('tr[data-record-id]').first
    expect(row).to_contain_text('127.0.0.1')
    row.locator('.js-view').click()
    fields = page.locator('#viewModal .activity-changes')
    expect(fields).to_be_visible()
    expect(fields.locator('thead th')).to_have_text(['Field', 'Old value', 'New value'])
    expect(fields.locator('tbody td')).to_have_text(['Records Section', 'Records Desk'])
    capture(page, 'activity-view')
    page.set_viewport_size({'width': 390, 'height': 844})
    capture(page, 'activity-mobile')
    assert fields.evaluate('t => t.getBoundingClientRect().right <= innerWidth')
    page.set_viewport_size({'width': 1366, 'height': 850})
    page.goto(base + 'admin/audit?q=system-information%2Fcontact%2Fsave&status=success')
    page.locator('tr[data-record-id] .js-view').first.click()
    expect(fields.locator('tbody td')).to_have_text(['555-0110', '555-0111'])
    page.goto(base + 'admin/audit?q=127.0.0.1')
    expect(page.locator('tr[data-record-id]').first).to_contain_text('127.0.0.1')
    print('PASS activity comparisons, IP display, search and mobile layout')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        page = signed_in(browser, base, 'admin')
        page.set_default_timeout(8000)
        errors = []
        page.on('pageerror', lambda error: errors.append(str(error)))
        page.set_viewport_size({'width': 1366, 'height': 850})
        check_information(browser, base, page)
        check_request_notes(page, base)
        check_registers(page, base)
        check_activity(page, base)
        check_contacts(browser, base, page)
        assert not errors, errors
