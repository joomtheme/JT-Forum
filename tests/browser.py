"""Playwright checks for a disposable fixture.sql site served on loopback."""
import base64
import json
import os
import subprocess
from pathlib import Path
from urllib.parse import parse_qs, urlsplit

from playwright.sync_api import sync_playwright

base = 'http://127.0.0.1:9101/index.php?option=com_jtforum'
out = Path(os.getenv('JT_SCREENSHOTS', '/tmp/jt-shots'))
out.mkdir(exist_ok=True)
assert os.environ['PGDATABASE'].startswith('jtqa')


def sql(query):
    return subprocess.check_output(['psql', '-XAt', '-v', 'ON_ERROR_STOP=1', '-c', query], text=True).strip()


def setting(name, value, component='com_jtforum'):
    sql(f"""UPDATE jt_extensions SET params=(params::jsonb || '{json.dumps({name: value})}'::jsonb)::text
        WHERE element='{component}'""")


def visit(query='', expected=1):
    response = page.goto(base + query, wait_until='domcontentloaded')
    assert response.status == 200, (response.status, page.title())
    assert page.locator('.jtforum-invite').count() == expected, (query, page.title())
    if expected:
        link = page.locator('.jtforum-ask, .jtforum-join a').first
        target = parse_qs(urlsplit(link.get_attribute('href')).query)['return'][0]
        assert base64.b64decode(target).decode() == page.url
        link.focus()
        assert link.evaluate('el => el === document.activeElement')
    return page.locator('.jtforum-invite')


def check_post_target(post_id):
    page.wait_for_url(f'**/*#jtforum-post-{post_id}')
    post = page.locator(f'#jtforum-post-{post_id}:target')
    post.wait_for()
    assert post.evaluate("el => getComputedStyle(el).outlineStyle === 'none'")
    number = post.locator('.jtforum-permalink')
    assert number.evaluate("el => el.hash === location.hash && getComputedStyle(el).fontWeight === '700'")
    assert page.locator('.jtforum-post:target').count() == 1


def check_category_grids(guest):
    role = 'guest' if guest else 'registered'
    topics, replies = sql("""SELECT count(DISTINCT t.id), count(p.id) FROM jt_jtforum_topics t
        LEFT JOIN jt_jtforum_posts p ON p.topic_id=t.id AND p.state=1
        WHERE t.catid=90 AND t.state=1""").split('|')
    setting('show_sidebar', 1)
    cards = page.locator('.jtforum-category-grid .jtforum-category-card')
    nav = page.locator('.jtforum-sidebar .jtforum-navigation-group')
    children = nav.locator('.jtforum-child-category a')
    for width in (1440, 390):
        page.set_viewport_size({'width': width, 'height': 880})
        setting('featured', [])
        visit('', int(guest))
        assert cards.count() == 1 and 'Joomla' in cards.inner_text()
        setting('featured', [90, 91, 92])
        for view, query in [('home', ''), ('categories', '&filter=categories')]:
            for index, title in enumerate(('Announcements', 'Support')):
                visit(query, int(guest))
                assert cards.count() == 1, (role, width, query, cards.all_text_contents())
                assert 'catid=90' in cards.get_attribute('href')
                assert f'Topics · {topics} Replies · {replies}' in ' '.join(cards.inner_text().split())
                drawer = page.locator('.jtforum-drawer')
                if not drawer.evaluate('el => el.open'):
                    drawer.locator('summary').first.click()
                assert children.all_inner_texts() == ['Announcements', 'Support']
                parent = nav.locator('a[href*="catid=90"]')
                child = children.nth(index)
                assert child.bounding_box()['x'] > parent.bounding_box()['x']
                if not index:
                    page.locator('.jtforum-layout').screenshot(path=out / f'{engine}-{view}-{role}-{width}.png')
                child.click()
                page.wait_for_url(lambda url: parse_qs(urlsplit(url).query).get('catid') == [str(91 + index)])
                assert page.locator('#jtforum-section-title').inner_text() == f'Joomla / {title}'
                assert child.get_attribute('aria-current') == 'location'
        setting('featured', [91])
        visit('', int(guest))
        assert cards.count() == 0
        visit('&catid=90', int(guest))
        assert cards.locator('span:nth-child(2)').all_inner_texts() == ['Announcements', 'Support']
        print(engine, role, width, 'category cards, counts and child links OK', flush=True)
    setting('featured', [])


with sync_playwright() as pw:
    engine = os.getenv('JT_BROWSER', 'chromium')
    browser = getattr(pw, engine).launch(executable_path=os.getenv('JT_EXECUTABLE'))
    print(f'::notice::{engine} {browser.version}', flush=True)
    page = browser.new_page()
    page.set_default_timeout(8000)
    topic = '&topicid=1&start=50'
    original = {c: sql(f"SELECT params FROM jt_extensions WHERE element='{c}'") for c in ('com_users', 'com_jtforum')}
    try:
        check_category_grids(guest=True)
        for width in [320, 375, 390, 768, 1024, 1440, 1920]:
            page.set_viewport_size({'width': width, 'height': 880})
            for name, query in [('home', ''), ('topic', topic)]:
                card = visit(query)
                assert page.locator('.jtforum-layout > .jtforum-credit:last-child').is_visible()
                page.evaluate('document.fonts.ready')
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth'), (name, width)
                if width in (390, 1440):
                    card.evaluate('el => el.scrollIntoView({block:"center",behavior:"instant"})')
                    page.evaluate('document.activeElement.blur()')
                    page.screenshot(path=out / f'{engine}-{name}-{width}.png')
                    card.screenshot(path=out / f'{engine}-{name}-{width}-card.png')
                    if os.getenv('JT_AXE'):
                        page.add_script_tag(path=os.environ['JT_AXE'])
                        print(name, width, page.evaluate("""async () => (await axe.run('.jtforum-frontend')).violations.map(v => [v.id,v.nodes.length,v.nodes[0].target])"""))
            print(engine, width, 'OK', flush=True)
        visit('')
        field = page.get_by_role('searchbox', name='Search the site')
        assert field.get_attribute('placeholder') == 'Search the site'
        help_text = page.locator('.jtforum-search-help p')
        assert not help_text.is_visible()
        summary = page.locator('.jtforum-search-help summary')
        summary.press('Enter')
        assert help_text.is_visible()
        summary.press('Space')
        assert not help_text.is_visible()
        field.fill('Joomla')
        field.press('Enter')
        page.wait_for_selector('#search-results')
        results = page.locator('#search-results').inner_text()
        assert 'Joomla article fixture' in results and 'çok dilli' in results, results
        visit('&topicid=1')
        page.locator('.jtforum-rail .jtforum-answer').click()
        check_post_target(52)
        assert 'start=50' in page.url and page.locator('#jtforum-post-52').count()
        page.locator('.jtforum-timeline a').first.click()
        check_post_target(0)
        page.locator('.jtforum-timeline a').last.click()
        check_post_target(53)
        page.keyboard.press('Tab')
        assert page.locator('#jtforum-post-53 .jtforum-permalink:focus-visible').evaluate(
            "el => getComputedStyle(el).outlineStyle !== 'none'")
        visit('&catid=90')
        visit('&catid=91', 0)
        visit('&topicid=2', 0)
        assert not page.locator('.jtforum-timeline').count()
        assert not page.locator('.jtforum-rail').is_visible()
        setting('show_contents', 0)
        visit('&topicid=2', 0)
        assert not page.locator('.jtforum-rail').is_visible()
        setting('show_contents', 1)
        for theme in ('light', 'dark'):
            setting('appearance', theme)
            for width in (320, 390, 1440):
                page.set_viewport_size({'width': width, 'height': 880})
                visit('&topicid=2', 0)
                drawer = page.locator('.jtforum-drawer')
                assert page.locator('.jtforum-frontend').get_attribute('data-bs-theme') == theme
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
                if theme == 'dark':
                    stamp = page.locator('.jtforum-author .text-body-secondary').first
                    assert stamp.evaluate('el => getComputedStyle(el).color') == 'rgb(196, 207, 223)'
                if width == 390 or width == 1440:
                    page.locator('.jtforum-layout').screenshot(path=out / f'{engine}-{theme}-single-{width}.png')
                    page.locator('.jtforum-credit').screenshot(path=out / f'{engine}-{theme}-credit-{width}.png')
                    page.locator('.jtforum-permalink').first.press('Enter')
                    check_post_target(0)
                    page.locator('.jtforum-post:target').screenshot(path=out / f'{engine}-{theme}-post-{width}.png')
                drawer.locator('summary').first.press('Enter')
                assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
                drawer.locator('summary').first.press('Enter')
        sql('UPDATE jt_jtforum_topics SET locked=1 WHERE id=1')
        visit(topic, 0)
        sql('UPDATE jt_jtforum_topics SET locked=0 WHERE id=1')
        setting('show_sidebar', 0)
        setting('appearance', 'dark')
        for query in ['', topic]:
            card = visit(query)
            assert page.locator('.jtforum-drawer').count() == 0
            page.evaluate("document.documentElement.dir='rtl'")
            assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
            card.screenshot(path=out / f'{engine}-dark-rtl-{bool(query)}.png')
        assert page.locator('.jtforum-join a').count() == 2
        for component, key in [('com_users', 'allowUserRegistration'), ('com_jtforum', 'guest_register')]:
            setting(key, 0, component)
            assert visit(topic).locator('a').count() == 1
            assert 'register' not in page.locator('.jtforum-join').inner_text().lower()
            setting(key, 1, component)
        for key, query in [('guest_discussion', topic), ('guest_login', '')]:
            setting(key, 0)
            visit(query, 0)
            setting(key, 1)
        visit(topic)
        page.keyboard.press('Enter')
        page.fill('#username', 'qa1')
        page.fill('#password', os.environ['JT_PASSWORD'])
        page.locator('#password').press('Enter')
        page.wait_for_selector('.jtforum-frontend')
        assert 'topicid=1' in page.url and 'start=50' in page.url, page.url
        assert not page.locator('.jtforum-invite').count()
        visit('', 0)
        check_category_grids(guest=False)
        sql('UPDATE jt_jtforum_topics SET locked=1 WHERE id=1')
        visit(topic, 0)
        assert not page.locator('.jtforum-quote').count()
        print('Login return, settings and ACL passed')
    finally:
        sql('UPDATE jt_jtforum_topics SET locked=0 WHERE id=1')
        for component, params in original.items():
            sql("UPDATE jt_extensions SET params='" + params.replace("'", "''") + "' WHERE element='" + component + "'")
        browser.close()
