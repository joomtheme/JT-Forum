"""Exercise category settings, topic details and independent sidebar tags on a jtqa site."""
import json
import os
import subprocess
from urllib.parse import parse_qs, urlsplit

from playwright.sync_api import sync_playwright

from dashboard import admin, login, out

assert os.environ['PGDATABASE'].startswith('jtqa')
base = 'http://127.0.0.1:9101/index.php?option=com_jtforum'
field = '#jtforum-support-'


def sql(query):
    return subprocess.check_output(['psql', '-XAt', '-v', 'ON_ERROR_STOP=1', '-c', query], text=True).strip()


def settings(page):
    page.goto(admin + 'index.php?option=com_config&view=component&component=com_jtforum')
    assert page.locator('#jform_show_sidebar_tags1').is_checked()
    page.locator('#jform_show_sidebar_tags0').evaluate('el => el.click()')
    page.locator('#jform_show_credit0').evaluate('el => el.click()')
    page.locator('#toolbar button').first.click()
    page.wait_for_load_state('load')
    assert sql("SELECT params::jsonb->>'show_sidebar_tags' FROM jt_extensions WHERE element='com_jtforum'") == '0'
    page.goto(base + '&topicid=1')
    assert page.locator('.jtforum-frontend').count() and not page.locator('.jtforum-credit').count()
    assert not page.locator('.jtforum-frontend a[href="https://github.com/joomtheme/JT-Forum"]').count()
    page.goto(admin + 'index.php?option=com_categories&task=category.edit&extension=com_jtforum&id=90')
    page.get_by_role('tab', name='Support Fields').click()
    control = '#jform_params_support_'
    for key, value in [('joomla', 'required'), ('php', 'optional'), ('hosting', 'required'), ('website', 'optional')]:
        assert page.input_value(control + key) == 'off'
        page.select_option(control + key, value)
    page.fill(control + 'joomla_options', '6.2.2\n6.1\nUnknown')
    page.fill(control + 'php_options', '8.5\n8.4\nOther')
    page.locator('#jform_params_support_joomla').scroll_into_view_if_needed()
    page.screenshot(path=out / 'support-settings.png')
    page.locator('#toolbar button').first.click()
    page.wait_for_load_state('load')
    params = json.loads(sql('SELECT params FROM jt_categories WHERE id=90'))
    assert params.get('support_joomla') == 'required', page.locator('joomla-alert').all_text_contents()
    assert params['support_php_options'].splitlines() == ['8.5', '8.4', 'Other']
    print('Saved Atum category fields and confirmed sidebar default', flush=True)


def configure_other_categories():
    # Give the fixture member create access to the third, unconfigured category.
    sql("""UPDATE jt_assets SET rules='{}' WHERE name='com_jtforum.category.91';
        UPDATE jt_assets SET rules=(rules::jsonb || '{"forum.tag":{"2":1}}'::jsonb)::text
        WHERE name='com_jtforum.category.90';
        INSERT INTO jt_tags (id,parent_id,lft,rgt,level,path,title,alias,published,access,language,
            description,params,metadesc,metadata,created_time,modified_time,images,urls)
        VALUES (99,1,100,101,1,'testing','Testing','testing',1,1,'*','','{}','','{}',now(),now(),'{}','{}')
        ON CONFLICT (id) DO NOTHING""")
    params = {'support_joomla': 'optional', 'support_joomla_options': 'Other\n5.x',
              'support_php': 'required', 'support_php_options': '8.3\nUnknown'}
    sql(f"UPDATE jt_categories SET params='{json.dumps(params)}' WHERE id=92")


def sidebar(page, topic, visible):
    sql(f"""UPDATE jt_extensions SET params=jsonb_set(params::jsonb,'{{show_sidebar_tags}}','{int(visible)}')::text
        WHERE element='com_jtforum'""")
    for width in [1440, 390]:
        page.set_viewport_size({'width': width, 'height': 900})
        page.goto(base + topic)
        drawer = page.locator('.jtforum-drawer')
        if not drawer.evaluate('el => el.open'):
            drawer.locator('summary').first.click()
        assert page.locator('.jtforum-child-category a').count() == 2
        tags = drawer.locator('details:has(a[href*="tagid=99"])')
        assert tags.count() == int(visible)
        if visible and not tags.evaluate('el => el.open'):
            tags.locator('summary').click()
        assert page.locator('.jtforum-crumbs a[href*="tagid=99"]').inner_text() == 'Testing'
        drawer.screenshot(path=out / f'sidebar-{int(visible)}-{width}.png')
        page.locator('.jtforum-crumbs a[href*="tagid=99"]').click()
        page.wait_for_url('**/*tagid=99')
        assert 'Support topic' in page.locator('.jtforum-discussions').inner_text()
        page.goto(base + '&catid=90&compose=1')
        assert page.locator('#jtforum-tags').count() == 1


def submit(page):
    page.locator('#jtforum-editor button[type=submit]').last.click()
    page.wait_for_load_state('load')


def exercise(page, manager):
    page.set_default_timeout(13000)
    page.goto(base)
    page.locator('.jtforum-ask').click()
    page.fill('#username', 'qa1')
    page.fill('#password', os.environ['JT_PASSWORD'])
    page.locator('#password').press('Enter')
    page.wait_for_selector('.jtforum-create')
    for width in [1440, 390]:
        page.set_viewport_size({'width': width, 'height': 960})
        for category, joomla, php in [(92, ['Other', '5.x'], ['8.3', 'Unknown']), (91, [], []),
                                      (90, ['6.2.2', '6.1', 'Unknown'], ['8.5', '8.4', 'Other'])]:
            page.goto(base + f'&catid={category}&compose=1')
            page.wait_for_selector('#jform_title')
            assert page.locator('.jtforum-support').count() == int(category != 91)
            for key, values in [('joomla', joomla), ('php', php)]:
                assert page.locator(field + key + ' option').all_text_contents()[1:] == values
            if category != 91:
                assert page.locator(field + 'php').evaluate('el=>el.required') == (category == 92)
                assert page.locator(field + 'joomla').evaluate('el=>el.required') == (category == 90)
        assert not page.locator(field + 'website').evaluate('el=>el.required')
        assert page.evaluate('document.documentElement.scrollWidth <= innerWidth')
        page.locator('.jtforum-support').screenshot(path=out / f'fields-{width}.png')

    page.fill('#jform_title', 'Support topic')
    page.frame_locator('#jtforum-editor iframe').first.locator('body').fill('Support question')
    page.select_option(field + 'joomla', '6.1')
    page.select_option(field + 'php', '8.4')
    page.fill(field + 'website', 'https://example.org/test')
    # Bypass the browser's required attribute to exercise the server-side redirect.
    page.locator(field + 'hosting').evaluate('el=>el.required=false')
    submit(page)
    assert 'draft=' in page.url, page.url
    assert page.input_value(field + 'joomla') == '6.1'
    assert page.input_value(field + 'php') == '8.4'
    assert page.input_value(field + 'website') == 'https://example.org/test'
    page.fill(field + 'hosting', 'Örnek hosting')
    page.fill(field + 'website', 'ftp://example.org/file')
    submit(page)
    assert 'draft=' in page.url and page.input_value(field + 'hosting') == 'Örnek hosting'
    assert page.input_value('#jform_title') == 'Support topic'
    assert page.input_value(field + 'website') == 'ftp://example.org/file'
    page.fill(field + 'website', 'https://example.org/test')
    assert not page.locator('.jtforum-sidebar a[href*="tagid=99"]').count()
    page.locator('#jtforum-tags').evaluate("""el => {
        el.value='99'; el.dispatchEvent(new Event('change', {bubbles:true}));
    }""")
    submit(page)
    page.wait_for_selector('.jtforum-technical')
    topic_id = int(parse_qs(urlsplit(page.url).query)['topicid'][0])
    topic = f'&topicid={topic_id}'
    assert page.locator('.jtforum-support').count() == 0
    guest = page.context.browser.new_page()
    guest.goto(base + topic)
    assert 'https://example.org/test' in guest.locator('.jtforum-technical').inner_text()
    sql("UPDATE jt_categories SET access=2 WHERE id=90")
    assert guest.goto(base + topic).status == 404
    assert guest.locator('.jtforum-technical').count() == 0
    sql("UPDATE jt_categories SET access=1 WHERE id=90")
    guest.close()
    assert page.locator('.jtforum-technical dd').all_inner_texts() == ['6.1', '8.4', 'Örnek hosting', 'https://example.org/test']
    for width in [390, 1440]:
        page.set_viewport_size({'width': width, 'height': 900})
        page.locator('.jtforum-technical').screenshot(path=out / f'details-{width}.png')
    for enabled in [True, False]:
        sidebar(page, topic, enabled)
    print('Category switching, required values, URL, drafts, topic tags and filters passed', flush=True)
    sql("""UPDATE jt_categories SET params=jsonb_set(params::jsonb,'{support_joomla_options}','"6.2.2"')::text
        WHERE id=90""")
    page.goto(base + topic + '&editpost=0')
    assert page.input_value(field + 'joomla') == '6.1'
    page.fill(field + 'hosting', 'New host')
    submit(page)
    assert 'New host' in page.locator('.jtforum-technical').inner_text()
    assert '6.1' in page.locator('.jtforum-technical').inner_text()
    page.goto(base + '&topicid=1&editpost=0')
    assert not page.locator('.jtforum-support [required]').count()
    submit(page)
    assert 'draft=' not in page.url and not page.locator('.jtforum-technical').count()
    manager.goto(admin + 'index.php?option=com_jtforum&view=moderation' + topic + '&editpost=0')
    manager.fill(field + 'hosting', 'Admin host')
    manager.fill(field + 'website', 'ftp://example.org/')
    manager.locator('#toolbar button').first.click()
    manager.wait_for_load_state('load')
    assert 'draft=' in manager.url and manager.input_value(field + 'hosting') == 'Admin host'
    manager.fill(field + 'website', '')
    manager.locator('#toolbar button').first.click()
    manager.wait_for_load_state('load')
    assert sql(f"SELECT support_details::jsonb->>'hosting' FROM jt_jtforum_topics WHERE id={topic_id}") == 'Admin host'
    print('Removed choices, legacy topic, member and administrator edits passed', flush=True)


if __name__ == '__main__':
    with sync_playwright() as pw:
        browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
        manager = browser.new_page(viewport={'width': 1440, 'height': 1060})
        manager.set_default_timeout(12000)
        login(manager)
        settings(manager)
        configure_other_categories()
        exercise(browser.new_page(), manager)
        browser.close()
