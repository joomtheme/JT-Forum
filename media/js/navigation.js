// A native disclosure keeps the menu operable when scripting is unavailable.
for (const drawer of document.querySelectorAll('.jtforum-frontend .jtforum-drawer')) {
    const narrow = matchMedia('(max-width: 991.98px)');
    const summary = drawer.querySelector('summary');
    const key = () => 'jtforum.drawer.' + (narrow.matches ? 'mobile' : 'desktop');
    const restore = (element, name, initial) => {
        try {
            const value = localStorage.getItem(name);
            element.open = value === null ? initial : value === 'true';
        } catch {
            element.open = initial;
        }
    };
    const remember = (element, name) => {
        try {
            localStorage.setItem(name, String(element.open));
        } catch {
            // Private browsing may restrict storage. Native controls still work.
        }
    };
    const resize = () => {
        if (drawer.contains(document.activeElement)) {
            summary.focus();
        }
        restore(drawer, key(), !narrow.matches);
    };
    drawer.addEventListener('toggle', () => remember(drawer, key()));
    drawer.querySelectorAll('.jtforum-navigation-group').forEach((group, index) => {
        const name = 'jtforum.group.' + index;
        restore(group, name, group.open);
        group.addEventListener('toggle', () => remember(group, name));
    });
    resize();
    narrow.addEventListener('change', resize);
    drawer.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && drawer.open) {
            drawer.open = false;
            summary.focus();
        }
    });
}

// Count a visible first page. Reading must still work if reporting is unavailable.
const impression = document.querySelector('.jtforum-frontend .jtforum-impression');
if (impression) {
    const report = () => {
        if (document.visibilityState !== 'visible') {
            return;
        }
        document.removeEventListener('visibilitychange', report);
        fetch(impression.action, {
            method: 'POST',
            mode: 'same-origin',
            body: new FormData(impression),
        }).catch(() => {});
    };
    document.addEventListener('visibilitychange', report);
    report();
}

for (const thread of document.querySelectorAll('.jtforum-frontend .jtforum-thread')) {
    const contents = thread.querySelector('.jtforum-contents');
    if (contents) {
        const headings = thread.querySelectorAll('#jtforum-post-0 .jtforum-message :is(h2,h3,h4,h5,h6)');
        for (const [index, heading] of headings.entries()) {
            const title = heading.textContent.trim();
            if (!title) {
                continue;
            }
            heading.id = 'jtforum-heading-' + index;
            heading.tabIndex = -1;
            const link = document.createElement('a');
            link.href = '#' + heading.id;
            link.textContent = title;
            contents.querySelector('nav').append(link);
            contents.hidden = false;
        }
    }
    const position = thread.querySelector('.jtforum-position');
    if (position) {
        const posts = [...thread.querySelectorAll('.jtforum-post[data-position]')];
        let pending = false;
        const update = () => {
            pending = false;
            const current = posts.findLast(post => post.getBoundingClientRect().top <= innerHeight * 0.4) || posts[0];
            if (current && position.querySelector('strong').textContent !== current.dataset.position) {
                position.querySelector('strong').textContent = current.dataset.position;
                position.querySelector('progress').value = Number(current.dataset.position);
            }
        };
        const schedule = () => {
            if (!pending) {
                pending = true;
                requestAnimationFrame(update);
            }
        };
        addEventListener('scroll', schedule, { passive: true });
        addEventListener('resize', schedule);
        update();
    }
    for (const reply of thread.querySelectorAll('.jtforum-actions a[href="#jtforum-editor"]')) {
        reply.addEventListener('click', () => {
            const editor = thread.querySelector('#jtforum-editor');
            editor.open = true;
            editor.querySelector('summary').focus();
        });
    }
}

// Follow explicit template changes first and OS preferences otherwise.
for (const forum of document.querySelectorAll('.jtforum-frontend[data-appearance="auto"]')) {
    const media = matchMedia('(prefers-color-scheme: dark)');
    const apply = () => {
        const theme = forum.parentElement.closest('[data-bs-theme]')?.dataset.bsTheme;
        forum.dataset.bsTheme = ['light', 'dark'].includes(theme) ? theme : (media.matches ? 'dark' : 'light');
    };
    apply();
    media.addEventListener('change', apply);
    const observer = new MutationObserver(apply);
    for (let parent = forum.parentElement; parent; parent = parent.parentElement) {
        observer.observe(parent, { attributes: true, attributeFilter: ['data-bs-theme'] });
    }
}
