"""Atum on the disposable Joomla site with JT Forum English and Turkish translations."""
import os
import subprocess
from pathlib import Path
from urllib.parse import parse_qs, urlsplit

from playwright.sync_api import sync_playwright

assert os.environ['PGDATABASE'].startswith('jtqa')
out = Path(os.getenv('JT_SCREENSHOTS', '/tmp/jt-shots'))
out.mkdir(exist_ok=True)
admin = 'http://127.0.0.1:9101/administrator/'


def login(page):
    page.route('**/*', lambda route: route.abort() if route.request.resource_type in ('xhr', 'fetch') else route.continue_())
    page.goto(admin + 'index.php?option=com_jtforum')
    page.fill('input[name=username]', 'jtadmin')
    page.fill('input[name=passwd]', os.environ['JT_ADMIN_PASSWORD'])
    page.locator('button[type=submit]').first.click()
    page.wait_for_selector('#content')


def dashboard(page, lang, titles):
    subprocess.run(['psql', '-XAtc', f"""UPDATE jt_users SET params=jsonb_set(COALESCE(NULLIF(params, ''), '{{}}')::jsonb,
        '{{admin_language}}','"{lang}"')::text WHERE username='jtadmin'"""], check=True)
    login(page)
    page.goto(admin + 'index.php?option=com_jtforum')
    cards = page.locator('.jtforum .row .card')
    assert [text.strip() for text in cards.locator('h2').all_inner_texts()] == titles, cards.all_inner_texts()
    assert page.locator("#toolbar-options").count() == 1
    for index, reports in enumerate(['', '1', None]):
        link = cards.nth(index).locator('a')
        params = parse_qs(urlsplit(link.get_attribute('href')).query, keep_blank_values=True)
        if reports is None:
            assert params['extension'] == ['com_jtforum'] and params['view'] == ['categories']
        else:
            assert params['view'] == ['moderation'] and params['filter[reports]'] == [reports]
    for width in [1440, 390]:
        page.set_viewport_size({'width': width, 'height': 930})
        page.evaluate('document.fonts.ready')
        positions = [card.bounding_box() for card in cards.all()]
        assert len({box['y'] for box in positions}) == (3 if width == 390 else 1)
        assert all(box['x'] + box['width'] <= width + 1 for box in positions)
        page.locator('.jtforum').screenshot(path=out / f'dashboard-{lang}-{width}.png')
    page.goto(admin + 'index.php?option=com_config&view=component&component=com_jtforum')
    label = 'JT Forum imzasını göster' if lang == 'tr-TR' else 'Show JT Forum credit'
    assert page.locator('#jform_show_credit-lbl').inner_text().strip() == label
    assert page.locator('#jform_show_credit1').is_checked()
    print(lang, 'dashboard links, toolbar, credit option and layouts passed')


if __name__ == '__main__':
    with sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
        dashboard(browser.new_page(), 'tr-TR', ['Tüm konular', 'Açık şikâyetler', 'Kategoriler'])
        dashboard(browser.new_page(), 'en-GB', ['All topics', 'Open reports', 'Categories'])
        browser.close()
