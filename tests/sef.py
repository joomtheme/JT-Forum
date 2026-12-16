"""Joomla SEF, native menu assignment, access checks and alias editing."""
import os
import subprocess
from urllib.parse import urlsplit

from playwright.sync_api import sync_playwright

from dashboard import admin, login, out
from updates import sql

host = 'http://127.0.0.1:9101'
forum = host + '/topluluk'
category = forum + '/joomla'
topic = category + '/forum-kurallari'
nested = category + '/support/forum-kurallari'


def visit(page, url, expected=200):
    response = page.goto(url)
    assert response.status == expected, (url, response.status, page.title())
    assert not response.request.redirected_from, page.url
    return page


def canonical(page, url):
    assert page.locator('link[rel=canonical]').evaluate_all('links => links.map(a => a.href)') == [url]


def submit(page, title, alias):
    page.fill('#jform_title', title)
    page.fill('#jform_alias', alias)
    page.wait_for_function('window.tinymce?.activeEditor?.initialized')
    page.evaluate("tinymce.activeEditor.setContent('<p>Test message</p>')")
    page.locator('#jtforum-editor button[type=submit]').last.click()
    page.wait_for_load_state('load')


def test(browser):
    page = browser.new_page()
    page.set_default_timeout(12000)
    visit(page, forum)
    assert page.locator('a[href="/topluluk/joomla"]').count()
    assert page.locator('a[href="/topluluk/joomla/support"]').count()
    assert page.locator('a[href="/topluluk/joomla/forum-kurallari"]').count()
    field = page.get_by_role('searchbox', name='Search the site')
    field.fill('Joomla')
    field.press('Enter')
    hit = page.locator('#search-results a').filter(has_text='çok dilli').first
    target = hit.evaluate('a => a.href')
    assert target.split('?')[0] == topic, target
    hit.click()
    page.wait_for_url(target)
    canonical(page, topic)
    for path in (category, forum + '/category/90'):
        visit(page, path)
        canonical(page, category)
    visit(page, category + '/support')
    canonical(page, category + '/support')
    visit(page, nested)
    assert 'Nested message' in page.locator('.jtforum-message').first.inner_text()
    visit(page, forum + '/topic/1?start=50#jtforum-post-52')
    assert page.url.endswith('/topic/1?start=50#jtforum-post-52')
    canonical(page, topic + '?start=50')
    assert page.locator('#jtforum-post-52').count()
    visit(page, topic)
    page.locator('.jtforum-rail .jtforum-answer').click()
    page.wait_for_url(topic + '?start=50#jtforum-post-52')
    permalink = page.locator('#jtforum-post-52 .jtforum-permalink')
    assert permalink.evaluate('a => a.href') == page.url
    permalink.click()
    page.reload()
    assert page.locator('#jtforum-post-52.jtforum-accepted').count()
    canonical(page, topic + '?start=50')
    print('Menu alias, category paths, Finder, legacy URLs, canonical, answer and post links passed')

    hidden = sql("SELECT id FROM jt_jtforum_topics WHERE alias='unpublished'")
    child = sql("SELECT id FROM jt_jtforum_topics WHERE catid=92 AND alias='forum-kurallari'")
    for url in [category + '/unpublished', forum + '/topic/' + hidden, category + '/missing']:
        visit(page, url, 404)
    for restriction in ('access=2', 'published=0'):
        sql(f'UPDATE jt_categories SET {restriction} WHERE id=90')
        try:
            for url in (category, nested, topic, category + '/support', forum + '/category/90',
                        forum + '/category/92', forum + '/topic/1', forum + '/topic/' + child):
                visit(page, url, 404)
                assert not page.locator('.jtforum-message').count()
        finally:
            sql('UPDATE jt_categories SET access=1, published=1 WHERE id=90')
    print('Restricted and unpublished category ancestors and hidden topics denied through both routes')

    visit(page, topic + '?start=50')
    page.locator('.jtforum-join a').first.click()
    page.fill('#username', 'qa1')
    page.fill('#password', os.environ['JT_PASSWORD'])
    page.locator('#password').press('Enter')
    page.wait_for_selector('#jtforum-post-52')
    assert page.url == topic + '?start=50', page.url
    sql('UPDATE jt_categories SET access=2 WHERE id=90')
    try:
        visit(page, nested)
        visit(page, forum + '/topic/' + child)
        assert 'Nested message' in page.locator('.jtforum-message').first.inner_text()
    finally:
        sql('UPDATE jt_categories SET access=1 WHERE id=90')
    visit(page, category + '?compose=1')
    submit(page, 'Joomla! Türkiye Forumuna Hoş Geldiniz – Forum Kuralları', '')
    rules = category + '/joomla-turkiye-forumuna-hos-geldiniz-forum-kurallari'
    assert page.url == rules, page.url
    canonical(visit(page, rules), rules)
    for alias, expected in [('', 'forum-kurallari-2'), ('support', 'support-2')]:
        visit(page, category + '?compose=1')
        submit(page, 'Forum Kuralları', alias)
        assert page.url == category + '/' + expected, page.url
    visit(page, page.url + '?editpost=0')
    assert page.input_value('#jform_alias') == 'support-2'
    submit(page, 'Başlık değişti', 'support-2')
    assert urlsplit(page.url).path.endswith('/support-2'), page.url
    visit(page, category + '/support-2?editpost=0')
    submit(page, 'Başlık değişti', 'kurallar')
    assert urlsplit(page.url).path.endswith('/kurallar'), page.url
    assert 'Başlık değişti' in page.title()
    print('Guest login return, duplicate titles, child collision, stable title edits and explicit aliases passed')


if __name__ == '__main__':
    assert sql('SELECT current_database()').startswith('jtqa')
    with sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
        test(browser)
        subprocess.run(['psql', '-X', '-f', 'tests/sef_languages.sql'], check=True)
        page = browser.new_page()
        for prefix, description in [('/en/community', 'Open Source Joomla Forum Component'),
                                    ('/tr/topluluk', 'Açık Kaynak Joomla Forum Bileşeni')]:
            url = host + prefix + '/joomla/forum-kurallari'
            visit(page, url)
            canonical(page, url)
            credit = page.locator('.jtforum-credit')
            assert ' '.join(credit.inner_text().split()) == 'JT Forum · ' + description
            link = credit.locator('a')
            assert link.inner_text() == 'JT Forum' and link.get_attribute('href') == 'https://github.com/joomtheme/JT-Forum'
            assert link.get_attribute('target') == '_blank'
            assert set(link.get_attribute('rel').split()) == {'noopener', 'noreferrer'}
            credit.screenshot(path=out / f'credit-{prefix[1:3]}.png')
            visit(page, host + prefix + '/topic/1')
            canonical(page, url)
        visit(page, host + '/tr/topluluk/joomla/support/forum-kurallari')
        visit(page, host + '/en/community/joomla/support/forum-kurallari', 404)
        print('Language Filter, separate menu aliases and language-specific category passed')
        manager = browser.new_page()
        login(manager)
        manager.goto(admin + 'index.php?option=com_categories&task=category.edit&extension=com_jtforum&id=92')
        manager.fill('#jform_alias', 'kurallar')
        manager.locator('#toolbar button').first.click()
        manager.wait_for_load_state('load')
        assert sql("SELECT alias FROM jt_categories WHERE id=92") == 'kurallar'
        assert sql("SELECT alias FROM jt_jtforum_topics WHERE title='Başlık değişti'") == 'kurallar-2'
        visit(page, host + '/tr/topluluk/joomla/kurallar')
        visit(page, host + '/tr/topluluk/joomla/kurallar-2')
        assert 'Başlık değişti' in page.title()
        print('Atum child-category rename reserved the path and moved the conflicting topic')
        browser.close()
