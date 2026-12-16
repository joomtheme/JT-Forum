"""Round-trip links through Joomla's editor, storage and frontend renderer."""
import os

from playwright.sync_api import sync_playwright

assert os.environ['PGDATABASE'].startswith('jtqa')
base = 'http://127.0.0.1:9101/index.php?option=com_jtforum'
links = {
    '/kullanim-kosullari': 'Kullanım Koşulları',
    '/gizlilik-politikasi': 'Gizlilik Politikası',
    'https://example.org/help?a=1&b=2#faq': 'External help',
}
markup = ' '.join(f'<a href="{href}" style="color:red" target="{target}">{label}</a>'
                  for (href, label), target in zip(links.items(), ('_blank', '_self', '_blank'))) + ' <a href="mailto:test@example.org">Text only</a>'


def save(page, editing=False):
    page.wait_for_function('window.tinymce?.activeEditor?.initialized')
    if editing:
        page.evaluate("tinymce.activeEditor.setContent(tinymce.activeEditor.getContent() + '<p>Edited</p>')")
    else:
        page.evaluate('html => tinymce.activeEditor.setContent(html)', markup)
    page.locator('#jtforum-editor button[type=submit]').last.click()
    page.wait_for_load_state('load')
    page.reload()


def verify(article, edited=False):
    body = article.locator('.jtforum-message')
    anchors = body.locator('a')
    assert anchors.count() == len(links), body.inner_html()
    assert 'Text only' in body.inner_text()
    if edited:
        assert 'Edited' in body.inner_text()
    for a, (href, text) in zip(anchors.all(), links.items()):
        assert a.get_attribute('href') == href and a.inner_text() == text, a.evaluate('a => a.outerHTML')
        if href == '/gizlilik-politikasi':
            assert a.evaluate('a => a.getAttributeNames()') == ['href']
            continue
        assert sorted(a.evaluate('a => a.getAttributeNames()')) == ['href', 'rel', 'target']
        assert a.get_attribute('target') == '_blank'
        assert set(a.get_attribute('rel').split()) == {'noopener', 'noreferrer'}
        with a.page.expect_popup() as opened:
            a.click()
        popup = opened.value
        popup.wait_for_load_state()
        assert popup.locator('body').inner_text() == 'Destination'
        assert popup.evaluate('window.opener === null && document.referrer === ""')
        assert popup.url.endswith(href), popup.url
        popup.close()


with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
    page = browser.new_page()
    # Fulfil both internal and external destinations inside the browser.
    for href in links:
        page.context.route('**' + href.split('?')[0] + '*', lambda route: route.fulfill(content_type='text/html', body='<p>Destination</p>'))
    page.set_default_timeout(12000)
    page.goto(base + '&topicid=1')
    assert 'Dil seçeneklerini' in page.locator('#jtforum-post-0').inner_text()
    page.locator('.jtforum-join a').first.click()
    page.fill('#username', 'qa1')
    page.fill('#password', os.environ['JT_PASSWORD'])
    page.locator('#password').press('Enter')
    page.wait_for_selector('.jtforum-frontend')
    page.goto(base + '&catid=90&compose=1')
    page.fill('#jform_title', 'Bağlantı denemesi')
    save(page)
    articles = page.locator('article[id^=jtforum-post-]')
    verify(articles.first)
    page.locator('#jtforum-editor summary').click()
    save(page)
    assert articles.count() == 2
    verify(articles.last)
    for article in (articles.first, articles.last):
        article.locator('a[href*="editpost="]').first.click()
        save(page, editing=True)
        verify(article, edited=True)
    articles.last.locator('a[href="/gizlilik-politikasi"]').click()
    page.wait_for_url('**/gizlilik-politikasi')
    assert len(page.context.pages) == 1
    print('Clickable links survived topic and reply creation, editing and reload')
    browser.close()
