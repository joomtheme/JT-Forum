"""Build the tracked Joomla sources and verify each archive against its inputs."""
from argparse import ArgumentParser
from hashlib import sha256
from io import BytesIO
from pathlib import Path
from subprocess import check_output
from xml.etree import ElementTree as ET
from zipfile import ZipFile, ZipInfo, ZIP_DEFLATED

root = Path(__file__).resolve().parents[1]
files = check_output(['git', 'ls-files', '-z'], cwd=root).decode().split('\0')[:-1]
manifest = ET.parse(root / 'package/pkg_jtforum.xml')
version = manifest.findtext('version')


def sources(prefix):
    result = {'LICENSE': (root / 'LICENSE').read_bytes()}
    for path in files:
        if not path.startswith(prefix):
            continue
        if not prefix and not path.startswith(('admin/', 'site/', 'media/', 'jtforum.xml', 'script.php')):
            continue
        assert Path(path).suffix in {'.php', '.xml', '.ini', '.css', '.js', '.json', '.sql'}, path
        result[path[len(prefix):]] = (root / path).read_bytes()
    return result


def archive(entries, xml):
    assert ET.fromstring(entries[xml]).findtext('version') == version
    stream = BytesIO()
    with ZipFile(stream, 'w') as out:
        for name, data in sorted(entries.items()):
            info = ZipInfo(name)
            info.external_attr = 0o100644 << 16
            out.writestr(info, data, compress_type=ZIP_DEFLATED, compresslevel=9)
    with ZipFile(stream) as check:
        assert check.testzip() is None
        assert {key: check.read(key) for key in check.namelist()} == entries
    return stream.getvalue()


package = sources('package/')
for child in manifest.findall('files/file'):
    name = child.get('id')
    group = child.get('group')
    prefix = f'plugins/{group}/{name}/' if group else ''
    xml = f'{name}.xml' if group else 'jtforum.xml'
    package['packages/' + child.text] = archive(sources(prefix), xml)
assert len([k for k in package if k.startswith('packages/')]) == 6
parser = ArgumentParser()
parser.add_argument('--preview', action='store_true', help='Build a disposable test ZIP without touching the release')
args = parser.parse_args()
name = 'preview' if args.preview else version
target = root / 'dist' / f'pkg_jtforum-{name}.zip'
payload = archive(package, 'pkg_jtforum.xml')
if not args.preview and target.exists() and target.read_bytes() != payload:
    raise SystemExit('Versioned ZIP differs. Use --preview for development or select a new release version.')
target.write_bytes(payload)
digest = sha256(target.read_bytes()).hexdigest()
target.with_suffix('.zip.sha256').write_text(f'{digest}  {target.name}\n')
print(digest, target.name)
