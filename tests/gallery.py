"""Browser upload and private download regression. Uses an isolated qa1 fixture."""
import os
import struct
import zlib
from playwright.sync_api import sync_playwright


def chunk(tag, data):
    return struct.pack('>I', len(data)) + tag + data + struct.pack('>I', zlib.crc32(tag + data))


size = 2048
png = b'\x89PNG\r\n\x1a\n' + chunk(b'IHDR', struct.pack('>IIBBBBB', size, size, 8, 2, 0, 0, 0))
png += chunk(b'IDAT', zlib.compress((b'\0' + b'\x26\x55\x88' * size) * size)) + chunk(b'IEND', b'')
base = 'http://127.0.0.1:9101'
with sync_playwright() as pw:
    browser = pw.chromium.launch(executable_path=os.getenv('JT_EXECUTABLE'))
    page = browser.new_page()
    page.set_default_timeout(12000)
    page.goto(base + '/index.php?option=com_jtforum&topicid=1&start=50')
    page.locator('.jtforum-join a').first.click()
    page.fill('#username', 'qa1')
    page.fill('#password', os.environ['JT_PASSWORD'])
    page.locator('#password').press('Enter')
    page.locator('#jtforum-editor summary').click()
    page.frame_locator('#jtforum-editor iframe').first.locator('body').fill('Galeri testi')
    page.set_input_files('#jtforum-attachments', [
        {'name': name, 'mimeType': 'image/png', 'buffer': png} for name in ['örnek.png', 'ikinci.png']
    ])
    page.locator('.jtforum-compose button[type=submit]').last.click()
    page.wait_for_selector('.jtforum-enlarge')
    link = page.locator('.jtforum-picture a').last.evaluate('a => a.href')
    assert browser.new_context().request.get(link).status == 404
    assert page.request.get(link).body() == png
    page.locator('.jtforum-enlarge').last.click()
    page.wait_for_selector('dialog[open] canvas:visible')
    page.keyboard.press('ArrowLeft')
    page.wait_for_selector('dialog[open] canvas:visible')
    page.keyboard.press('Escape')
    assert not page.locator('dialog[open]').count()
    print('Upload, guest denial, member download and gallery passed')
    browser.close()
