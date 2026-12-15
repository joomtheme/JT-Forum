/**
 * Progressive file selection. Native input remains usable without JavaScript.
 */
for (const area of document.querySelectorAll('[data-jtforum-upload]')) {
    const input = area.querySelector('input[type="file"]');
    const selected = area.querySelector('[data-jtforum-selected]');
    const error = area.querySelector('[data-jtforum-error]');
    const hint = area.querySelector('[data-jtforum-drop-hint]');
    const count = Number(area.dataset.maxCount);
    const limit = Number(area.dataset.maxBytes);
    const formatter = new Intl.NumberFormat(document.documentElement.lang || 'en', {
        maximumFractionDigits: 1,
    });

    const extensions = input.accept.toLowerCase().split(',');
    const valid = files => files.length <= count
        && files.every(file => file.size > 0 && file.size <= limit
            && extensions.some(extension => file.name.toLowerCase().endsWith(extension)));

    const refresh = () => {
        const files = Array.from(input.files || []);
        selected.replaceChildren();
        for (const file of files) {
            const item = document.createElement('li');
            item.textContent = file.name + ' (' + formatter.format(file.size / 1024) + ' KiB)';
            selected.append(item);
        }
        const okay = valid(files);
        error.hidden = okay;
        input.setCustomValidity(okay ? '' : error.textContent.trim());
    };

    input.addEventListener('change', refresh);
    refresh();

    if (typeof DataTransfer !== 'function') {
        continue;
    }
    hint.hidden = false;

    area.addEventListener('dragover', event => {
        if (!event.dataTransfer?.types.includes('Files')) {
            return;
        }
        event.preventDefault();
        area.classList.add('is-dragging');
    });
    area.addEventListener('dragleave', event => {
        if (!area.contains(event.relatedTarget)) {
            area.classList.remove('is-dragging');
        }
    });
    area.addEventListener('drop', event => {
        event.preventDefault();
        area.classList.remove('is-dragging');
        const files = Array.from(event.dataTransfer?.files || []);
        if (!files.length) {
            return;
        }
        if (!valid(files)) {
            error.hidden = false;
            return;
        }
        try {
            const transfer = new DataTransfer();
            for (const file of files) {
                transfer.items.add(file);
            }
            // Dropping replaces the previous selection, just like the file chooser.
            input.files = transfer.files;
            refresh();
        } catch {
            hint.hidden = true;
        }
    });
}
