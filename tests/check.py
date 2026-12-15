"""Offline source checks. Run from the project root."""
import json
import re
import subprocess
from pathlib import Path
from xml.etree import ElementTree as ET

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
