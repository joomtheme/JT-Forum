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


with sync_playwright() as pw:
    engine = os.getenv('JT_BROWSER', 'chromium')
    browser = getattr(pw, engine).launch(executable_path=os.getenv('JT_EXECUTABLE'))
    page = browser.new_page()
    page.set_default_timeout(8000)
    topic = '&topicid=1&start=50'
    original = {c: sql(f"SELECT params FROM jt_extensions WHERE element='{c}'") for c in ('com_users', 'com_jtforum')}
    try:
        for width in [320, 375, 390, 768, 1024, 1440, 1920]:
            page.set_viewport_size({'width': width, 'height': 880})
            for name, query in [('home', ''), ('topic', topic)]:
                card = visit(query)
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
        visit('&catid=90')
        visit('&catid=91', 0)
        visit('&topicid=2', 0)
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
        print('Login return, settings and ACL passed')
    finally:
        sql('UPDATE jt_jtforum_topics SET locked=0 WHERE id=1')
        for component, params in original.items():
            sql("UPDATE jt_extensions SET params='" + params.replace("'", "''") + "' WHERE element='" + component + "'")
        browser.close()
