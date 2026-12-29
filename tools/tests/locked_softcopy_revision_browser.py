"""Verify a locked approved softcopy can receive a new revision through My Requests."""
from dashboard_scope_browser import demo_site, signed_in, sql, expect
from revision_template_browser import post


def exercise(browser, base):
    sql("""
        UPDATE softcopy_documents SET created_by=5, title='sample test data 1',
            document_number='R&D-AR-001' WHERE id=1;
        UPDATE files SET locked_at=NOW(), locked_by=3
            WHERE id=(SELECT file_id FROM softcopy_revisions WHERE id=1);
    """)
    original = """SELECT f.id, f.storage_name, f.fingerprint, f.locked_at, f.locked_by
        FROM softcopy_revisions r JOIN files f ON f.id=r.file_id WHERE r.id=1"""
    before = sql(original)
    assert before and 'NULL' not in before
    admin = signed_in(browser, base, 'admin')
    direct = base + 'documents/softcopy?layout=table&folder=all'
    admin.goto(direct)
    expect(admin.locator('#reqSoftcopy option[value="1"]')).to_be_disabled()
    post(admin, base + 'documents/softcopy/direct', type='softcopy_revise', softcopy_id='1',
         subject='Direct replacement', title='New procedure', new_revision_level='01', page_number='2',
         files={'revision_attachment': {'name': 'direct.txt', 'mimeType': 'text/plain', 'buffer': b'Direct edit'}})
    admin.goto(direct)
    expect(admin.locator('#appAlertModal')).to_contain_text('locked after approval')
    print('PASS direct replacement remains blocked in the form and on the server')

    requester = signed_in(browser, base, 'staff')
    requester.goto(base + 'my-requests')
    requester.locator('[data-new-request]').click()
    modal = requester.locator('#editModal')
    modal.locator('#requestActionPicker').select_option('softcopy_revise')
    modal.locator('#reqSoftcopy-search').fill('sample test data 1')
    option = requester.locator('#reqSoftcopy-search-list [role=option]')
    expect(option).to_have_count(1)
    expect(option).to_contain_text('R&D-AR-001')
    option.click()
    expect(modal.locator('#reqSoftcopy')).to_have_value('1')
    modal.locator('#reqSubject').fill('Update a locked procedure')
    modal.locator('#revisionPages').fill('2')
    modal.locator('#revisionFile').set_input_files({
        'name': 'revision.txt', 'mimeType': 'text/plain', 'buffer': b'Revised procedure content'
    })
    modal.get_by_role('button', name='Submit Request').click()
    requester.locator('#confirmProceed').click()
    expect(requester.locator('#appAlertModal')).to_contain_text('Request submitted for approval')
    request_id = sql("SELECT id FROM requests WHERE type='softcopy_revise' AND softcopy_id=1 AND status='submitted'")
    assert request_id.isdigit()
    assert sql('SELECT current_revision_id FROM softcopy_documents WHERE id=1') == '1'
    print('PASS search, select and submit a revision while the original remains current')

    for reviewer in ('leader', 'manager', 'controller'):
        page = signed_in(browser, base, reviewer)
        post(page, base + 'my-tasks/softcopy/decide', id=request_id, decision='approved')
    assert sql(f'SELECT status FROM requests WHERE id={request_id}') == 'completed'
    assert sql("""SELECT r.revision_number FROM softcopy_documents d
        JOIN softcopy_revisions r ON r.id=d.current_revision_id
        JOIN files f ON f.id=r.file_id WHERE d.id=1 AND f.status='approved'
        AND f.id<>(SELECT file_id FROM softcopy_revisions WHERE id=1)""") == '2'
    assert sql(original) == before
    print('PASS approval creates a new revision and preserves the original file and lock')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        exercise(browser, base)
