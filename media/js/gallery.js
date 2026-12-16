// Draw only images checked by the same-origin, permission-checked download controller.
// The original is never an inline image or persistent browser cache entry.
async function draw(link, canvas, thumbnail, signal) {
    const url = new URL(link.href);
    url.searchParams.set('raster', '1');
    const response = await fetch(url, {
        mode: 'same-origin', credentials: 'same-origin', redirect: 'error', cache: 'no-store', signal,
    });
    // Some hosts strip custom headers. Cross-check the attachment metadata and file signature.
    const header = response.headers.get('X-JTForum-Image');
    const type = link.dataset.mime || header;
    if (response.status !== 200 || !['image/png', 'image/jpeg', 'image/webp'].includes(type)
        || (header !== null && header !== type)
        || !response.headers.get('Content-Disposition')?.startsWith('attachment')
        || response.headers.get('Content-Type')?.split(';')[0].trim() !== 'application/octet-stream') {
        throw new Error('Image unavailable');
    }
    const bytes = new Uint8Array(await response.arrayBuffer());
    const signature = {
        'image/png': [137, 80, 78, 71, 13, 10, 26, 10],
        'image/jpeg': [255, 216, 255],
        'image/webp': [82, 73, 70, 70], // RIFF
    }[type];
    if (bytes.byteLength > 1048576 || (link.dataset.size && bytes.byteLength !== Number(link.dataset.size))
        || (type === 'image/webp' && String.fromCharCode(...bytes.slice(8, 12)) !== 'WEBP')
        || !signature.every((value, i) => bytes[i] === value)) {
        throw new Error('Invalid image data');
    }
    const bitmap = await createImageBitmap(new Blob([bytes], { type }));
    try {
        const { width, height } = bitmap;
        if (signal?.aborted || width > 4096 || height > 4096 || width * height > 16000000) {
            throw new Error('Cannot draw image');
        }
        const scale = thumbnail ? Math.min(1, 480 / width, 320 / height) : 1;
        canvas.width = Math.max(1, Math.floor(width * scale));
        canvas.height = Math.max(1, Math.floor(height * scale));
        canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
    } finally {
        bitmap.close();
    }
}

function initGallery(dialog) {
    const stage = dialog.querySelector('.jtforum-stage');
    const canvas = stage.querySelector('canvas');
    const spinner = stage.querySelector('.spinner-border');
    const error = stage.querySelector('[role="alert"]');
    const save = dialog.querySelector('.jtforum-save');
    const previous = dialog.querySelector('.jtforum-previous');
    const next = dialog.querySelector('.jtforum-next');
    let links = [];
    let index = 0;
    let request;

    async function show(position) {
        request?.abort();
        request = new AbortController();
        const { signal } = request;
        index = (position + links.length) % links.length;
        const link = links[index];
        const filename = link.querySelector('.jtforum-file-name')?.textContent ?? link.textContent;
        save.href = link.href;
        dialog.querySelector('bdi').textContent = filename;
        dialog.querySelector('.jtforum-count').textContent = (index + 1) + ' / ' + links.length;
        previous.hidden = next.hidden = links.length === 1;
        canvas.setAttribute('aria-label', filename);
        canvas.hidden = error.hidden = true;
        canvas.width = 0;
        spinner.hidden = false;
        stage.setAttribute('aria-busy', 'true');
        try {
            await draw(link, canvas, false, signal);
            if (!signal.aborted) {
                canvas.hidden = false;
            }
        } catch {
            if (!signal.aborted) {
                error.hidden = false;
            }
        } finally {
            if (!signal.aborted) {
                spinner.hidden = true;
                stage.setAttribute('aria-busy', 'false');
            }
        }
    }

    dialog.querySelector('.jtforum-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => {
        request?.abort();
        canvas.width = 0;
        save.removeAttribute('href');
        links = [];
    });
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog || event.target === stage) {
            dialog.close();
        }
    });
    previous.addEventListener('click', () => show(index - 1));
    next.addEventListener('click', () => show(index + 1));
    const direction = () => getComputedStyle(dialog).direction === 'rtl' ? -1 : 1;
    dialog.addEventListener('keydown', (event) => {
        if (!event.altKey && !event.ctrlKey && !event.metaKey && links.length > 1 && ['ArrowLeft', 'ArrowRight'].includes(event.key)) {
            event.preventDefault();
            show(index + (event.key === 'ArrowRight' ? 1 : -1) * direction());
        }
    });
    let start;
    stage.addEventListener('touchstart', ({ touches }) => {
        start = touches.length === 1 ? touches[0] : null;
    }, { passive: true });
    stage.addEventListener('touchend', ({ changedTouches }) => {
        if (start && links.length > 1) {
            const dx = start.clientX - changedTouches[0].clientX;
            const dy = start.clientY - changedTouches[0].clientY;
            if (Math.abs(dx) > Math.max(48, Math.abs(dy))) {
                show(index + Math.sign(dx) * direction());
            }
        }
        start = null;
    });

    // Queue visible fallbacks one at a time to bound decoder memory on long threads.
    let queue = Promise.resolve();
    function enqueue(button) {
        const item = button.closest('.jtforum-picture');
        const notice = item.querySelector('.jtforum-preview-error');
        queue = queue.then(async () => {
            const thumb = document.createElement('canvas');
            try {
                await draw(item.querySelector('a'), thumb, true);
                button.prepend(thumb);
                notice.hidden = true;
                button.hidden = false;
            } catch {
                button.hidden = true;
                notice.hidden = false;
            }
        });
    }
    const observer = 'IntersectionObserver' in window && new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (entry.isIntersecting) {
                observer.unobserve(entry.target);
                enqueue(entry.target.querySelector('.jtforum-enlarge'));
            }
        }
    }, { rootMargin: '240px' });

    for (const button of dialog.closest('.jtforum-discussions').querySelectorAll('.jtforum-enlarge')) {
        const item = button.closest('.jtforum-picture');
        const image = button.querySelector('img');
        const fallback = () => {
            image?.remove();
            item.querySelector('.jtforum-preview-error').hidden = true;
            button.hidden = true;
            if (observer) {
                observer.observe(item);
            } else {
                enqueue(button);
            }
        };
        if (!image || (image.complete && !image.naturalWidth)) {
            fallback();
        } else {
            image.addEventListener('error', fallback, { once: true });
        }
        if (dialog.showModal && window.createImageBitmap) {
            button.disabled = false;
            button.addEventListener('click', () => {
                links = Array.from(item.closest('.jtforum-files').querySelectorAll('.jtforum-picture a'));
                dialog.showModal();
                show(links.indexOf(item.querySelector('a')));
            });
        }
    }
}

for (const dialog of document.querySelectorAll('.jtforum-frontend .jtforum-gallery')) {
    initGallery(dialog);
}
