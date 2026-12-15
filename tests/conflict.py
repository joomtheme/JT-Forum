"""Two independent Joomla sessions edit the same topic on the loopback fixture."""
import os
import subprocess

from playwright.sync_api import sync_playwright

assert os.environ['PGDATABASE'].startswith('jtqa')
base = 'http://127.0.0.1:9101/index.php?option=com_jtforum&topicid=3'


def editor(page):
    return page.frame_locator('#jtforum-editor iframe').first.locator('body')


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
    first, second = [browser.new_context().new_page() for _ in range(2)]
    for page in (first, second):
        page.set_default_timeout(15000)
        page.goto(base)
        page.locator('.jtforum-join a').first.click()
        page.fill('#username', 'qa1')
        page.fill('#password', os.environ['JT_PASSWORD'])
        page.locator('#password').press('Enter')
        page.wait_for_selector('.jtforum-frontend')
        page.goto(base + '&editpost=0')
        editor(page).wait_for()
    revision = 'input[name="jform[revision]"]'
    assert first.input_value(revision) == second.input_value(revision)
    for page, message in [(first, 'First writer'), (second, 'İkinci taslak')]:
        page.fill('#jform_title', message)
        editor(page).fill(message)
        page.locator('#jtforum-editor button[type=submit]').last.click()
        page.wait_for_load_state('domcontentloaded')
    second.wait_for_selector('text=This message changed while you were editing.', state='attached')
    assert second.input_value('#jform_title') == 'İkinci taslak'
    assert editor(second).inner_text() == 'İkinci taslak'
    assert 'First writer' in second.locator('#jtforum-post-0').inner_text()
    query = "SELECT title FROM jt_jtforum_topics WHERE id=3"
    assert subprocess.check_output(['psql', '-XAtc', query], text=True).strip() == 'First writer'
    print('Two sessions: newer edit retained and conflicting draft restored')
    browser.close()
