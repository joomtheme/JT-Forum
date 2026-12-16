"""Round-trip selected and complete quotes on a disposable Joomla site."""
import os
from playwright.sync_api import sync_playwright

from dashboard import out

assert os.environ['PGDATABASE'].startswith('jtqa')
base = 'http://127.0.0.1:9101/index.php?option=com_jtforum'
topic = base + '&topicid=1&start=50'

with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
    page = browser.new_page(viewport={'width': 1440, 'height': 900})
    page.set_default_timeout(12000)
    page.goto(topic)
    assert not page.locator('.jtforum-quote').count()
    page.locator('.jtforum-join a').first.click()
    page.fill('#username', 'qa1')
    page.fill('#password', os.environ['JT_PASSWORD'])
    page.locator('#password').press('Enter')
    page.wait_for_selector('.jtforum-quote')
    page.goto(base + '&topicid=2')
    assert not page.locator('.jtforum-quote').count()
    page.goto(topic)
    source = page.locator('#jtforum-post-52')
    original = source.locator('.jtforum-permalink').evaluate('a => a.href')
    source.locator('.jtforum-quote').press('Enter')
    editor = page.frame_locator('#jtforum-editor iframe').first.locator('body')
    editor.locator('blockquote').wait_for()
    page.keyboard.type('First response')
    assert editor.locator('blockquote + p').inner_text() == 'First response'
    assert editor.locator('blockquote a').evaluate('a => a.href') == original
    assert editor.locator('blockquote a').inner_text() == 'Test 2 #53'

    # Select a literal text fragment. Never treat the quoted text as markup.
    opening = page.locator('#jtforum-post-0')
    opening.locator('.jtforum-message').evaluate("""el => {
        el.textContent = 'Skip <b>Türkçe</b> & more';
        window.getSelection().setBaseAndExtent(el.firstChild, 5, el.firstChild, 18);
    }""")
    opening.locator('.jtforum-quote').click()
    assert editor.locator('blockquote').count() == 2
    assert editor.locator('blockquote').last.locator('p').last.inner_text() == '<b>Türkçe</b>'
    assert not editor.locator('blockquote b').count()
    page.keyboard.type('Second response')
    page.locator('#jtforum-editor button[type=submit]').last.click()
    post = page.locator('.jtforum-post:target')
    post.locator('blockquote').last.wait_for()
    page.reload()
    assert post.locator('blockquote + p').all_inner_texts() == ['First response', 'Second response']
    assert post.locator('blockquote a').first.evaluate('a => a.href') == original
    assert not post.locator('blockquote b').count()
    post.screenshot(path=out / 'quoted-reply.png')
    page.set_viewport_size({'width': 390, 'height': 844})
    assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
    post.screenshot(path=out / 'quoted-reply-mobile.png')
    post.locator('.jtforum-quote').click()
    assert editor.locator('blockquote').count() == 1
    assert 'First response' in editor.inner_text() and 'Test 2 #53' not in editor.inner_text()
    page.evaluate("tinymce.activeEditor.setContent('A'.repeat(9990))")
    source.locator('.jtforum-quote').click()
    assert page.locator('#jtforum-quote-limit').is_visible()
    assert editor.inner_text() == 'A' * 9990
    page.evaluate("tinymce.activeEditor.hide()")
    field = page.locator('#jform_body')
    field.fill('Source draft')
    source.locator('.jtforum-quote').click()
    page.keyboard.type('Plain response')
    assert field.input_value().startswith('Source draft<blockquote>')
    assert field.input_value().endswith('</blockquote>\nPlain response')
    post.locator('a[href*="editpost="]').first.click()
    page.wait_for_selector('#jtforum-editor[open]')
    assert not page.locator('.jtforum-quote').count()
    page.goto(topic)
    page.locator('.jtforum-post').last.locator('blockquote a').first.click()
    page.wait_for_url(original)
    assert page.locator('#jtforum-post-52:target').count()
    print('Quotes, selection, drafts, permissions, mobile and source links passed')
    browser.close()
