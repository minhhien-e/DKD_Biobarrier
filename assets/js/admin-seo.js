document.querySelectorAll('[data-seo-card]').forEach((card) => {
    const tabs = Array.from(card.querySelectorAll('[data-seo-tab]'));
    const panels = Array.from(card.querySelectorAll('[data-seo-panel]'));

    const activate = (name) => {
        tabs.forEach((tab) => {
            const active = tab.dataset.seoTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
            tab.tabIndex = active ? 0 : -1;
        });
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.seoPanel !== name;
        });
    };

    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => activate(tab.dataset.seoTab));
        tab.addEventListener('keydown', (event) => {
            if (!['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
            event.preventDefault();
            const next = event.key === 'Home' ? 0 : event.key === 'End' ? tabs.length - 1
                : (index + (event.key === 'ArrowRight' ? 1 : -1) + tabs.length) % tabs.length;
            activate(tabs[next].dataset.seoTab);
            tabs[next].focus();
        });
    });

    if (window.location.hash === '#seo-metadata') {
        activate('metadata');
    } else if (window.location.hash === '#' + card.id) {
        activate('schema');
    }
});

document.querySelectorAll('[data-seo-copy-url]').forEach((button) => {
    button.hidden = false;
    const target = document.getElementById(button.dataset.seoCopyUrl);
    const message = document.getElementById('seo-copy-status');
    button.addEventListener('click', async () => {
        try {
            await navigator.clipboard.writeText(target.textContent.trim());
            message.textContent = 'Đã sao chép URL.';
        } catch {
            const range = document.createRange();
            range.selectNodeContents(target);
            const selection = window.getSelection();
            selection.removeAllRanges();
            selection.addRange(range);
            message.textContent = 'Đã chọn URL. Dùng chức năng sao chép của trình duyệt.';
        }
    });
});

document.querySelectorAll('[data-json-ld-editor]').forEach((component) => {
    const generator = component.querySelector('[data-json-ld-generate]');
    const editor = component.querySelector('[data-json-ld-value]');
    const status = component.querySelector('[data-json-ld-status]');
    const state = component.querySelector('[data-json-ld-state]');
    const save = component.querySelector('[data-json-ld-save]');
    const initialValue = editor.value;
    const savedState = state.textContent;
    const hasDraft = component.hasAttribute('data-json-ld-draft');

    const showStatus = (message, error = false) => {
        status.textContent = message;
        status.toggleAttribute('data-error', error);
        status.hidden = false;
    };

    editor.addEventListener('input', () => {
        const changed = hasDraft || editor.value !== initialValue;
        state.textContent = changed ? 'Chưa lưu' : savedState;
        state.toggleAttribute('data-draft', changed);
        if (save) save.disabled = !changed;
        editor.removeAttribute('aria-invalid');
        status.hidden = true;
    });

    generator?.addEventListener('click', () => {
        const value = generator.dataset.jsonLdGenerate.replace(/\r\n?/g, '\n');
        if (editor.value === value) {
            showStatus('Mẫu tự sinh đã có trong ô JSON-LD.');
            return;
        }
        if (editor.value.trim() && editor.value !== initialValue
            && !window.confirm('Thay nội dung chưa lưu trong ô JSON-LD bằng mẫu tự sinh?')) return;
        editor.value = value;
        editor.dispatchEvent(new Event('input', { bubbles: true }));
        editor.focus();
        editor.setSelectionRange(0, 0);
        editor.scrollTop = 0;
        showStatus(value === initialValue ? 'Đã khôi phục mẫu tự sinh.' : 'Đã điền mẫu tự sinh vào ô JSON-LD.');
    });

    editor.form?.addEventListener('submit', (event) => {
        if (event.submitter?.matches('[data-json-ld-auto]')) {
            if (!window.confirm('Xóa bản JSON-LD tùy chỉnh và dùng schema tự động?')) event.preventDefault();
            return;
        }
        try {
            const document = JSON.parse(editor.value);
            const nodes = Array.isArray(document) ? document : [document];
            if (!nodes.length || !nodes.every(node => node && typeof node === 'object'
                && !Array.isArray(node) && Object.keys(node).length > 0)) {
                throw new Error();
            }
        } catch {
            event.preventDefault();
            editor.setAttribute('aria-invalid', 'true');
            showStatus('JSON-LD chưa hợp lệ. Kiểm tra cú pháp trước khi lưu.', true);
            editor.focus();
        }
    });
});

document.querySelectorAll('[data-seo-metadata]').forEach((form) => {
    const fallback = JSON.parse(form.dataset.seoMetadata);
    const card = form.closest('[data-seo-card]');
    const fields = {
        title: 'pageTitle', description: 'metaDescription', canonical_url: 'canonicalUrl',
        robots: 'metaRobots', og_title: 'ogTitle', og_description: 'ogDescription', og_image: 'ogImage',
    };
    const preview = card.querySelectorAll('[data-seo-preview]');
    const state = card.querySelector('[data-seo-preview-state]');

    const url = (value) => {
        if (!value || value.startsWith('//') || /[\\\s]/.test(value)) return '';
        try {
            const parsed = new URL(/^[a-z][a-z0-9+.-]*:/i.test(value) ? value : value.replace(/^\/+/, ''), form.dataset.seoBase);
            return ['https:', 'http:'].includes(parsed.protocol) && !parsed.username && !parsed.password ? parsed.href : '';
        } catch {
            return '';
        }
    };
    const update = () => {
        const draft = { ...fallback };
        if (form.elements.is_active.checked) {
            for (const [name, key] of Object.entries(fields)) {
                const value = form.elements.namedItem(name)?.value.trim();
                if (value) draft[key] = value;
            }
            draft.ogTitle = form.elements.og_title.value.trim() || draft.pageTitle;
            draft.ogDescription = form.elements.og_description.value.trim() || draft.metaDescription;
            draft.canonicalUrl = (!draft.canonicalUrl.includes('#') && url(draft.canonicalUrl)) || fallback.canonicalUrl;
        }
        preview.forEach((node) => {
            const value = draft[node.dataset.seoPreview] || '';
            if (node.tagName === 'IMG') {
                const source = url(value);
                node.hidden = !source;
                if (source) node.src = source;
                else node.removeAttribute('src');
            } else {
                node.textContent = value;
            }
        });
        state.textContent = 'Bản xem thử từ các thay đổi chưa lưu.';
    };
    form.addEventListener('input', update);
    card.querySelector('[data-seo-suggest]')?.addEventListener('click', (event) => {
        const suggestions = JSON.parse(event.currentTarget.dataset.seoSuggest);
        for (const [name, value] of Object.entries(suggestions)) {
            const field = form.elements.namedItem(name);
            if (field && !field.value.trim() && typeof value === 'string') {
                field.value = value.slice(0, field.maxLength);
            }
        }
        update();
    });
    if (form.hasAttribute('data-seo-draft')) update();
});
