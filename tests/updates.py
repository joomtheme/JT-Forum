"""Exercise Atum's full package upgrade on the disposable tests/site.sh --updates site."""
import os
from functools import partial
from hashlib import sha256
from http.server import SimpleHTTPRequestHandler, ThreadingHTTPServer
from pathlib import Path
from subprocess import check_output
from tempfile import TemporaryDirectory
from threading import Thread
from xml.etree import ElementTree as ET
from zipfile import ZipFile

from playwright.sync_api import sync_playwright

from dashboard import admin, login, out

manifest = ET.parse('package/pkg_jtforum.xml')
current = manifest.findtext('version')
package = Path(f'dist/pkg_jtforum-{current}.zip')
base, patch = current.rsplit('.', 1)
future = f'{base}.{int(patch) + 1}'
site = manifest.findtext('updateservers/server')
changes = manifest.findtext('changelogurl')


def sql(query):
    return check_output(['psql', '-XAt', '-v', 'ON_ERROR_STOP=1', '-c', query], text=True).strip()


def snapshot():
    queries = [
        'SELECT * FROM jt_jtforum_topics',
        'SELECT * FROM jt_jtforum_posts',
        'SELECT * FROM jt_jtforum_subscriptions',
        "SELECT * FROM jt_categories WHERE extension='com_jtforum'",
        "SELECT name,rules FROM jt_assets WHERE name LIKE 'com_jtforum%'",
        "SELECT extension_id,element,folder,enabled,params FROM jt_extensions WHERE element LIKE '%jtforum%'",
    ]
    return [sql(f'SELECT row_to_json(t)::text FROM ({q}) t ORDER BY 1') for q in queries]


def serve_update(folder, url):
    # Simulate a higher package revision only. Keep all six child archives intact.
    archive = folder / f'pkg_jtforum-{future}.zip'
    with ZipFile(package) as src, ZipFile(archive, 'w') as dst:
        for item in src.infolist():
            data = src.read(item)
            if item.filename == 'pkg_jtforum.xml':
                xml = ET.fromstring(data)
                xml.find('version').text = future
                data = ET.tostring(xml, encoding='utf-8', xml_declaration=True)
            dst.writestr(item, data)
    feed = ET.parse('updates/update.xml')
    update = feed.find('update')
    update.find('version').text = future
    update.find('downloads/downloadurl').text = url + archive.name
    update.find('changelogurl').text = url + 'changelog.xml'
    update.find('sha256').text = sha256(archive.read_bytes()).hexdigest()
    feed.write(folder / 'update.xml', encoding='utf-8')
    log = ET.parse('updates/changelog.xml')
    log.find(f"changelog[version='{current}']/version").text = future
    log.write(folder / 'changelog.xml', encoding='utf-8')


def test(page, url):
    assert sql('SELECT current_database()').startswith('jtqa')
    version = """SELECT manifest_cache::jsonb->>'version' FROM jt_extensions
                 WHERE element='pkg_jtforum' AND type='package' AND client_id=0"""
    assert sql(version) == '1.1.0'
    sql("""UPDATE jt_extensions SET enabled=0 WHERE element='jtforum' AND folder='task';
           UPDATE jt_jtforum_topics SET support_details='{"hosting":"Örnek"}' WHERE id=1;
           INSERT INTO jt_jtforum_subscriptions VALUES (9002,'topic',1,1);
           UPDATE jt_update_sites SET enabled=0""")
    before = snapshot()
    assert all(before) and len(before[-1].splitlines()) == 7
    login(page)
    page.unroute_all()
    page.goto(admin + 'index.php?option=com_installer&view=install')
    with page.expect_navigation():
        page.set_input_files('#install_package', package)
    assert sql(version) == current, page.inner_text('body')
    assert snapshot() == before
    registration = """SELECT e.element,s.type,s.enabled,s.location,e.changelogurl
        FROM jt_update_sites s JOIN jt_update_sites_extensions x USING(update_site_id)
        JOIN jt_extensions e USING(extension_id) WHERE e.element LIKE '%jtforum%'"""
    assert sql(registration) == f'pkg_jtforum|extension|1|{site}|{changes}', sql(registration)
    print('Manual upgrade, data and package registration passed', current)
    sql(f"UPDATE jt_update_sites SET location='{url}update.xml',last_check_timestamp=0 WHERE location='{site}'")
    page.goto(admin + 'index.php?option=com_installer&view=update')
    with page.expect_navigation():
        page.get_by_role('button', name='Check For Updates').click()
    row = page.locator('#installer-update tbody tr').filter(has_text=future)
    assert row.count() == 1 and current in row.inner_text(), page.inner_text('body')
    assert sql("""SELECT u.version FROM jt_updates u JOIN jt_extensions e USING(extension_id)
        WHERE u.element=e.element AND e.element='pkg_jtforum' AND u.client_id=e.client_id
        AND u.type=e.type""") == future
    row.locator('button[data-joomla-dialog]').click()
    item = ET.parse('updates/changelog.xml').findtext(f"changelog[version='{current}']/addition/item")
    page.get_by_text(item, exact=False).first.wait_for()
    page.screenshot(path=out / 'update-changelog.png')
    page.keyboard.press('Escape')
    row.locator('input[type=checkbox]').check()
    with page.expect_navigation():
        page.get_by_role('button', name='Update', exact=True).click()
    assert sql(version) == future, page.inner_text('body')
    assert snapshot() == before
    assert not sql("SELECT version FROM jt_updates WHERE element='pkg_jtforum'")
    assert sql(registration) == f'pkg_jtforum|extension|1|{site}|{changes}', sql(registration)
    page.screenshot(path=out / 'update-installed.png')
    print('Extensions Update discovery, changelog, installation and preservation passed', future)


if __name__ == '__main__':
    with TemporaryDirectory() as tmp, sync_playwright() as pw:
        handler = partial(SimpleHTTPRequestHandler, directory=tmp)
        with ThreadingHTTPServer(('127.0.0.1', 0), handler) as server:
            url = f'http://127.0.0.1:{server.server_port}/'
            serve_update(Path(tmp), url)
            Thread(target=server.serve_forever, daemon=True).start()
            browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
            try:
                test(browser.new_page(), url)
            finally:
                browser.close()
                server.shutdown()
