"""Offline source checks. Run from the project root."""
import hashlib
import json
import re
import subprocess
from pathlib import Path
from xml.etree import ElementTree as ET
from zipfile import ZipFile

files = [Path(p) for p in subprocess.check_output(['git', 'ls-files', '-z']).decode().split('\0') if p]
version = ET.parse('package/pkg_jtforum.xml').findtext('version')
assets = json.loads(Path('media/joomla.asset.json').read_text())
assert assets['version'] == version
for asset in assets['assets']:
    assert asset['version'] in ('auto', version)
    folder = 'css' if asset['type'] == 'style' else 'js'
    assert (Path('media', folder) / Path(asset['uri']).name).is_file()


def strings(path):
    result = {}
    for line in path.read_text(encoding='utf8').splitlines():
        if not line.strip() or line.startswith(';'):
            continue
        key, value = line.split('=', 1)
        assert key not in result and value.startswith('"') and value.endswith('"'), (path, key)
        result[key] = sorted(re.findall(r'%(?:\d+\$)?[sduf]', value))
    return result


for path in files:
    if path.suffix in ('.xml', '.svg'):
        doc = ET.parse(path).getroot()
        if doc.tag == 'extension':
            assert doc.findtext('version') == version, path
    if path.suffix == '.ini':
        pair = Path(str(path).replace('en-GB', 'tr-TR') if 'en-GB' in str(path)
                    else str(path).replace('tr-TR', 'en-GB'))
        assert strings(path) == strings(pair), path
    if path.suffix in ('.php', '.js'):
        cmd = ['php', '-l'] if path.suffix == '.php' else ['node', '--check']
        subprocess.run(cmd + [path], check=True, stdout=subprocess.DEVNULL)
    if path.name.startswith('README'):
        assert f'dist/pkg_jtforum-{version}.zip' in path.read_text()
        for link in re.findall(r'\]\(([^)]+)\)|(?:href|src)="([^"]+)"', path.read_text()):
            url = ''.join(link)
            if '://' not in url and not url.startswith('#'):
                assert Path(url.split('#')[0]).exists(), url
print('Checked', len(files), 'tracked paths for', version)

# Joomla's package client is site (0). An omitted client defaults to administrator.
package = ET.parse('package/pkg_jtforum.xml')
feed = 'https://raw.githubusercontent.com/joomtheme/JT-Forum/joomla-updates/updates/'
release = 'https://github.com/joomtheme/JT-Forum/releases/'
server, = package.findall('updateservers/server')
assert server.get('type') == 'extension' and server.text == feed + 'update.xml'
update, = ET.parse('updates/update.xml').findall('update')
log, = ET.parse('updates/changelog.xml').findall(f"changelog[version='{version}']")
for entry in (update, log):
    assert entry.findtext('element') == 'pkg_' + package.findtext('packagename')
    assert entry.findtext('type') == package.getroot().get('type') == 'package'
    assert entry.findtext('version') == version
assert update.findtext('client') == 'site'
assert package.findtext('changelogurl') == feed + 'changelog.xml'
assert update.findtext('changelogurl') == f'https://raw.githubusercontent.com/joomtheme/JT-Forum/v{version}/updates/changelog.xml'
assert any(item.text for item in log.findall('*/item'))
assert update.findtext('tags/tag') == 'stable'
assert update.findtext('php_minimum') == '8.3.0'
platform = update.find('targetplatform')
assert platform.get('name') == 'joomla'
for cms in ('6.2.2', '6.2.10', '6.3.0', '6.10.0'):
    assert re.match(platform.get('version'), cms), cms
for cms in ('5.4.0', '6.1.99', '6.2.0', '6.2.1', '7.0.0'):
    assert not re.match(platform.get('version'), cms), cms
zip_path = Path(f'dist/pkg_jtforum-{version}.zip')
download, = update.findall('downloads/downloadurl')
assert download.get('type') == 'full' and download.get('format') == 'zip'
assert download.text == f'{release}download/v{version}/{zip_path.name}'
assert update.findtext('infourl') == f'{release}tag/v{version}'
digest = hashlib.sha256(zip_path.read_bytes()).hexdigest()
assert update.findtext('sha256') == digest
assert zip_path.with_suffix('.zip.sha256').read_text().split() == [digest, zip_path.name]
print('Checked package update metadata, platform boundaries and ZIP digest')

# Only the current release belongs in dist. The untracked preview is a CI build.
assert {p for p in files if p.parent == Path('dist')} == {zip_path, zip_path.with_suffix('.zip.sha256')}
archived = {p.parent for p in files if p.parts[0] == 'archive'}
for folder in sorted(archived):
    old = folder.name
    assert folder == Path('archive') / old and old != version, folder
    package_path = folder / f'pkg_jtforum-{old}.zip'
    assert package_path in files, package_path
    with ZipFile(package_path) as archive:
        assert archive.testzip() is None, package_path
        assert ET.fromstring(archive.read('pkg_jtforum.xml')).findtext('version') == old, package_path
    if old != '1.0.1':
        assert folder / f'{old}.md' in files, folder
    algorithms = ('sha256', 'sha384', 'sha512') if old == '1.0.1' else ('sha256',)
    for algorithm in algorithms:
        checksum = package_path.with_suffix('.zip.' + algorithm)
        assert checksum in files, checksum
        digest = hashlib.new(algorithm, package_path.read_bytes()).hexdigest()
        assert checksum.read_text().split() == [digest, package_path.name], checksum
print('Verified', len(archived), 'archived packages and their checksums')
