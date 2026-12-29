"""Exercise navigation with the disposable documentation site."""
from dashboard_scope_browser import demo_site, signed_in, expect


with demo_site() as (browser, base):
    page = signed_in(browser, base, 'admin')
    page.set_viewport_size(dict(width=1280, height=800))
    rail = page.locator('#appSidebar')
    toggle = page.locator('#sidebarToggle')
    main = page.locator('#mainContent')
    width = main.bounding_box()['width']
    page.emulate_media(reduced_motion='no-preference')
    expect(rail).to_have_css('transition-property', 'width, min-width')
    toggle.click()
    expect(rail).to_have_css('width', '76px')
    assert main.bounding_box()['width'] > width
    expect(toggle).to_have_attribute('aria-expanded', 'false')
    rail.locator('.active').hover()
    expect(page.get_by_role('tooltip')).to_have_text('Overview')
    rail.locator('a[href$="/documents/hardcopy"]').click()
    page.wait_for_url('**/documents/hardcopy*')
    expect(rail).to_have_css('width', '76px')
    expect(rail.locator('.active')).to_have_attribute('aria-current', 'page')
    page.set_viewport_size(dict(width=390, height=844))
    toggle.click()
    expect(rail).to_have_class('app-sidebar is-open')
    expect(rail.locator('.side-heading').first).to_have_css('font-size', '10px')
    page.keyboard.press('Escape')
    expect(rail).to_have_attribute('aria-hidden', 'true')
    page.set_viewport_size(dict(width=1280, height=800))
    expect(rail).to_have_css('width', '76px')
    rail.locator('summary').click()
    expect(rail.locator('.side-sublinks')).to_be_visible()
    page.reload()
    expect(rail).to_have_css('width', '254px')
    page.set_viewport_size(dict(width=1280, height=480))
    links = rail.locator('.side-links')
    for compact in (False, True):
        if compact:
            toggle.click()
            expect(rail).to_have_css('width', '76px')
        target = links.locator('a[href$="/admin/backups"]')
        links.evaluate('(el) => el.scrollTop = el.scrollHeight')
        offset = links.evaluate('(el) => el.scrollTop')
        assert offset > 0
        with page.expect_navigation():
            target.click()
        assert links.evaluate('(el) => el.scrollTop') == offset
    for register in ('hardcopy', 'softcopy', 'scanned', 'external'):
        link = rail.locator(f'a[href$="/documents/{register}"]')
        label = link.inner_text().strip()
        link.click()
        page.wait_for_url(f'**/documents/{register}*')
        expect(page.locator('.topbar-label')).to_have_text(label)
    print('Sidebar navigation passed')
