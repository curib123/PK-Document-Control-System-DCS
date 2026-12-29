"""Check the hardcopy timeline for a partially returned loan in a disposable site."""
from dashboard_scope_browser import demo_site, signed_in, sql, insert, expect


def exercise(browser, base):
    sql('UPDATE hardcopy_documents SET retention_enabled=0')
    documents = [insert('hardcopy_documents', title=title, area_id=1, specific_id=1,
                        location_id=1, holder_id=5, created_by=5, creation_source='direct',
                        creation_reason='History fixture') for title in ('Returned item', 'Outstanding item')]
    request = insert('requests', reference='HISTORY-001', type='hardcopy_borrow', requested_by=5,
                     payload={'hardcopy_ids': documents}, status='completed')
    loan = insert('hardcopy_borrows', request_id=request, borrower_name='Example Borrower',
                  borrowed_on='2026-12-28', due_on='2026-12-31', approved_by=3,
                  created_at='2026-12-29 16:13:54')
    insert('hardcopy_borrow_documents', borrow_id=loan, hardcopy_id=documents[0], borrowed_location_id=1,
           returned_at='2026-12-29 16:16:49', returned_by_name='Example Returner',
           returned_location_id=1, return_confirmed_by=2)
    insert('hardcopy_borrow_documents', borrow_id=loan, hardcopy_id=documents[1], borrowed_location_id=2)

    page = signed_in(browser, base, 'admin')
    page.set_default_timeout(7000)
    modal = page.locator('#viewModal')
    history = modal.get_by_role('tabpanel', name='Borrow & Return History')
    events = history.locator('.doc-workflow-decision')

    def show_history(title):
        page.goto(base + 'documents/hardcopy?layout=table&folder=all')
        page.get_by_role('row').filter(has_text=title).get_by_role('button', name='View', exact=True).click()
        modal.get_by_role('tab', name='Borrow & Return History').click()
        expect(history).to_be_visible()

    show_history('Returned item')
    expect(events).to_have_count(2)
    expect(history.locator('.doc-workflow-date')).to_have_text('Dec 29, 2026')
    expect(events.first).to_contain_text('Borrow Recorded')
    expect(events.first.locator('time')).to_have_text('4:13:54 PM')
    expect(events.first).to_contain_text('Dennis Gabato')
    expect(events.first).to_contain_text('Example Borrower on 2026-12-28')
    expect(events.first).to_contain_text('expected return 2026-12-31')
    expect(events.last).to_contain_text('Return Confirmed')
    expect(events.last.locator('time')).to_have_text('4:16:49 PM')
    expect(events.last).to_contain_text('Nova Mae Magallen')
    expect(events.last).to_contain_text('Returned by Example Returner to Records Cabinet A')
    expect(history).not_to_contain_text('Not specified')
    history.locator('.doc-workflow-sort').select_option('newest')
    expect(events.first).to_contain_text('Return Confirmed')
    print('PASS separate borrow and return timestamps, actors, location and sorting')

    show_history('Outstanding item')
    expect(events).to_have_count(1)
    expect(events.first).to_contain_text('Borrow Recorded')
    expect(events.first.locator('time')).to_have_text('4:13:54 PM')
    print('PASS another item on the same loan only shows the borrow event')


if __name__ == '__main__':
    with demo_site() as (browser, base):
        exercise(browser, base)
