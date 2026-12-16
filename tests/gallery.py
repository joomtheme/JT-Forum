"""Browser upload and private download regression. Uses an isolated qa1 fixture."""
import base64
import os
import struct
import zlib
from playwright.sync_api import sync_playwright

from dashboard import admin, login, out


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
    upload = page.locator('#jtforum-attachments')
    assert upload.get_attribute('accept') == '.png,.jpg,.jpeg,.webp,.pdf,.txt'
    webp = base64.b64decode(page.evaluate("""() => {
        const canvas = document.createElement('canvas');
        canvas.width = 32;
        canvas.height = 24;
        canvas.getContext('2d').fillRect(1, 1, 14, 16);
        return canvas.toDataURL('image/webp').split(',')[1];
    }"""))
    image = {'name': 'duyurular.webp', 'mimeType': 'image/webp', 'buffer': webp}
    notice = page.locator('[data-jtforum-error]')
    for files, expected in [
        ([dict(image, name='örnek.gif')], 'örnek.gif — This file type is not allowed'),
        ([dict(image, buffer=b'')], 'The file is empty'),
        ([dict(image, buffer=b'a' * 1048577)], '1024 KiB'),
        ([image] * 4, 'up to 3 files'),
    ]:
        upload.set_input_files(files)
        assert notice.is_visible() and expected in notice.inner_text(), notice.inner_text()
        assert not upload.evaluate('input => input.checkValidity()')
    page.locator('[data-jtforum-upload]').evaluate("""area => {
        const dataTransfer = new DataTransfer();
        dataTransfer.items.add(new File(['xyz'], 'wrong.svg'));
        area.dispatchEvent(new DragEvent('drop', { dataTransfer, bubbles: true, cancelable: true }));
    }""")
    assert 'wrong.svg' in notice.inner_text()
    upload.set_input_files([{'name': 'örnek.png', 'mimeType': 'image/png', 'buffer': png}, image])
    assert not notice.is_visible() and upload.evaluate('input => input.checkValidity()')
    page.locator('.jtforum-compose button[type=submit]').last.click()
    reply = page.locator('.jtforum-post:target')
    reply.locator('.jtforum-enlarge').last.wait_for()
    assert 'duyurular.webp' in reply.inner_text()
    assert reply.evaluate("el => getComputedStyle(el).outlineStyle === 'none'")
    assert reply.locator('.jtforum-permalink').evaluate("el => el.hash === location.hash")
    reply.screenshot(path=out / 'webp-reply.png')
    link = page.locator('.jtforum-picture a').last.evaluate('a => a.href')
    assert browser.new_context().request.get(link).status == 404
    assert page.request.get(link).body() == webp
    preview = page.locator('.jtforum-picture img').last.evaluate('img => img.src')
    assert page.request.get(preview).headers['content-type'].startswith('image/jpeg')
    assert browser.new_context().request.get(preview).status == 404
    page.locator('.jtforum-enlarge').last.click()
    page.wait_for_selector('dialog[open] canvas:visible')
    assert page.locator('dialog[open] canvas').get_attribute('width') == '32'
    page.keyboard.press('ArrowLeft')
    page.wait_for_selector('dialog[open] canvas:visible')
    page.keyboard.press('Escape')
    assert not page.locator('dialog[open]').count()
    assert page.request.get(page.locator('.jtforum-picture a').first.evaluate('a => a.href')).body() == png
    print('Validation, WebP, PNG, guest denial, member download and gallery passed', flush=True)
    manager = browser.new_page()
    login(manager)
    options = admin + 'index.php?option=com_config&view=component&component=com_jtforum'
    manager.goto(options)
    manager.get_by_role('tab', name='Attachments', exact=True).click()
    formats = ['png', 'jpeg', 'webp', 'pdf', 'txt']
    for fmt in formats:
        assert manager.locator(f'#jform_attachment_{fmt}1').is_checked()
    manager.set_viewport_size({'width': 1440, 'height': 1100})
    manager.locator('#jform_attachment_txt1').scroll_into_view_if_needed()
    manager.screenshot(path=out / 'attachment-settings.png')
    for fmt in ['webp', 'jpeg']:
        manager.locator(f'#jform_attachment_{fmt}0').evaluate('el => el.click()')
    manager.locator('#toolbar button').first.click()
    manager.wait_for_load_state('load')
    page.reload()
    assert upload.get_attribute('accept') == '.png,.pdf,.txt'
    assert 'WebP' not in page.locator('#jtforum-attachment-help').text_content()
    page.locator('#jtforum-editor summary').click()
    page.set_viewport_size({'width': 390, 'height': 844})
    upload.set_input_files(image)
    assert 'duyurular.webp' in notice.inner_text() and notice.is_visible()
    page.locator('[data-jtforum-upload]').screenshot(path=out / 'disabled-webp.png')
    assert page.request.get(link).body() == webp
    assert page.request.get(preview).status == 200
    # Exercise the server-side policy with a stale form that still allows WebP.
    page.frame_locator('#jtforum-editor iframe').first.locator('body').fill('Preserve this draft')
    upload.evaluate("input => input.setCustomValidity('')")
    page.locator('.jtforum-compose button[type=submit]').last.click()
    page.wait_for_url('**/*draft=*')
    assert 'This file type is not allowed.' in page.locator('#system-message-container').inner_text()
    page.wait_for_function("window.tinymce?.activeEditor?.getContent().includes('Preserve this draft')")
    manager.goto(options)
    for fmt in formats:
        manager.locator(f'#jform_attachment_{fmt}0').evaluate('el => el.click()')
    manager.locator('#toolbar button').first.click()
    manager.wait_for_load_state('load')
    page.reload()
    assert page.locator('#jtforum-editor').count() and not upload.count()
    assert page.request.get(link).body() == webp
    print('Atum upload settings, mobile feedback and access to earlier attachments passed')
    browser.close()
