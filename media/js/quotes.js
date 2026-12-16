import { JoomlaEditor } from 'editor-api';

// Only take text from this post. Never copy markup, controls or attachments.
function quotedText(message) {
    const selection = window.getSelection();
    if (selection && !selection.isCollapsed && message.contains(selection.anchorNode)
        && message.contains(selection.focusNode)) {
        return selection.toString().trim() || message.innerText.trim();
    }
    // Avoid attributing a previous quotation to the member who answered it.
    if (message.querySelector('blockquote')) {
        const answer = [...message.childNodes]
            .filter(node => node.nodeName !== 'BLOCKQUOTE')
            .map(node => (node.innerText ?? node.textContent).trim())
            .filter(Boolean).join('\n');
        if (answer) {
            return answer;
        }
    }
    return message.innerText.trim();
}

function quoteMarkup(post, text) {
    const source = post.querySelector('.jtforum-permalink');
    const link = document.createElement('a');
    link.setAttribute('href', source.pathname + source.search + source.hash);
    link.textContent = post.querySelector('.jtforum-author strong').textContent + ' #' + post.dataset.position;
    const body = document.createElement('p');
    body.innerText = text;
    return '<blockquote><p><strong>' + link.outerHTML + '</strong></p>' + body.outerHTML + '</blockquote>';
}

function appendQuote(panel, field, editor, markup) {
    panel.open = true;
    const tiny = editor && editor.getType() === 'tinymce' ? editor.getRawInstance() : null;
    const visual = tiny && !tiny.isHidden();
    const draft = visual ? editor.getValue() : field.value;
    const content = draft + markup + (visual ? '<p><br></p>' : '\n');
    const warning = panel.querySelector('#jtforum-quote-limit');
    warning.hidden = Array.from(content).length <= 10000;
    if (!warning.hidden) {
        const clear = () => { warning.hidden = true; };
        if (visual) {
            tiny.once('input', clear);
        } else {
            field.addEventListener('input', clear, { once: true });
        }
        warning.focus();
        return;
    }
    if (visual) {
        tiny.focus();
        tiny.undoManager.transact(() => {
            editor.setValue(content);
            tiny.selection.setCursorLocation(tiny.getBody().lastElementChild, 0);
        });
        tiny.selection.scrollIntoView(tiny.getBody().lastElementChild);
    } else {
        field.focus();
        field.setRangeText(markup + '\n', draft.length, draft.length, 'end');
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.scrollTop = field.scrollHeight;
    }
    panel.scrollIntoView({ block: 'nearest' });
}

for (const thread of document.querySelectorAll('.jtforum-frontend .jtforum-thread')) {
    const panel = thread.querySelector('#jtforum-editor');
    const field = panel?.querySelector('textarea[name="jform[body]"]');
    if (!field || !panel.querySelector('#jtforum-quote-limit')) {
        continue;
    }
    for (const button of thread.querySelectorAll('.jtforum-quote')) {
        const post = button.closest('.jtforum-post');
        const message = post.querySelector('.jtforum-message');
        button.hidden = false;
        // Capture a selection before the browser moves focus to the button.
        let selected;
        button.addEventListener('pointerdown', () => { selected = quotedText(message); });
        button.addEventListener('click', event => {
            const text = (event.detail && selected) || quotedText(message);
            selected = null;
            const editor = JoomlaEditor.get(field.id);
            const insert = () => appendQuote(panel, field, editor, quoteMarkup(post, text));
            if (editor && editor.getType() === 'tinymce' && !editor.getRawInstance().initialized) {
                editor.getRawInstance().once('init', insert);
            } else {
                insert();
            }
        });
    }
}
