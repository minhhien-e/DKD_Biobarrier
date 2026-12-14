// ========================================================
// 2. Xem trước ảnh ngay lập tức & kiểm tra định dạng / 5MB
// ========================================================

const adminMessages = JSON.parse(document.querySelector('[data-admin-messages]')?.dataset.adminMessages || '{}');
const adminMessage = (key, parameters = {}) =>
    (adminMessages[key] || key).replace(/\{(\w+)\}/g, (tag, name) => parameters[name] ?? tag);

document.addEventListener('DOMContentLoaded', () => {
    if (!window.tinymce) return;

    window.tinymce.init({
        selector: 'textarea[data-rich-text]',
        height: 360,
        menubar: 'file edit view insert format table tools',
        plugins: 'advlist autolink lists link image media table code fullscreen autoresize',
        toolbar: 'undo redo | blocks | bold italic underline strikethrough | forecolor backcolor | alignleft aligncenter alignright | bullist numlist outdent indent | link image media table | code fullscreen',
        branding: false,
        promotion: false,
        browser_spellcheck: true,
        convert_urls: false,
        relative_urls: false,
        remove_script_host: false,
        setup: (editor) => {
            editor.on('change input undo redo', () => editor.save());
        },
    });
});

function showProblemDetails(form, problem) {
    form.querySelectorAll('[data-field-error], [data-form-error]').forEach((element) => element.remove());

    const formError = document.createElement('div');
    formError.dataset.formError = 'true';
    formError.className = 'admin-form-error';
    formError.textContent = problem.detail || adminMessage('invalid_data');
    form.prepend(formError);

    Object.entries(problem.errors || {}).forEach(([field, message]) => {
        const input = form.querySelector(`[name="${CSS.escape(field)}"]`);
        if (!input) return;

        input.setAttribute('aria-invalid', 'true');
        const error = document.createElement('p');
        error.dataset.fieldError = 'true';
        error.className = 'admin-field-error';
        error.textContent = message;
        input.closest('div')?.appendChild(error);
    });
}

document.addEventListener('submit', async (event) => {
    if (event.defaultPrevented) return;
    const form = event.target.closest('form[enctype="multipart/form-data"]');
    if (!form) return;

    event.preventDefault();
    const submit = form.querySelector('button[type="submit"]');
    if (submit) submit.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: form.method || 'POST',
            body: new FormData(form),
            headers: { Accept: 'application/problem+json, text/html' },
        });

        if (!response.ok) {
            const problem = await response.json();
            showProblemDetails(form, problem);
            return;
        }

        window.location.assign(response.url);
    } catch (error) {
        showProblemDetails(form, { detail: adminMessage('network') });
    } finally {
        if (submit) submit.disabled = false;
    }
});

document.addEventListener('change', (event) => {
    const filter = event.target.closest('select[data-admin-auto-filter]');
    filter?.form?.requestSubmit();
});

document.querySelectorAll('[data-slug-check]').forEach((form) => {
    const sourceField = form.dataset.slugSource;
    const source = form.elements.namedItem(sourceField);
    const slug = form.elements.slug;
    const language = form.elements.language_code;
    const message = form.querySelector('[data-slug-message]');
    let lastSource = source.value.trim();
    let automatic = !slug.value.trim();
    let revision = 0;
    let pending = null;
    let waitingToSubmit = false;

    const showError = (error = '', blocking = true) => {
        slug.setCustomValidity(blocking ? error : '');
        if (error && blocking) {
            slug.setAttribute('aria-invalid', 'true');
        } else {
            slug.removeAttribute('aria-invalid');
        }
        message.textContent = error;
        message.hidden = !error;
    };

    const clearCheck = () => {
        revision++;
        pending = null;
        showError();
    };

    const checkSlug = (candidate = '') => {
        const title = source.value.trim();
        if (!title && !candidate) return;

        const requestId = ++revision;
        const url = new URL(form.dataset.slugCheck, window.location.href);
        url.searchParams.set(sourceField, title);
        if (candidate) url.searchParams.set('slug', candidate);
        if (form.dataset.slugEntityId) url.searchParams.set('id', form.dataset.slugEntityId);
        if (language?.value) url.searchParams.set('language_code', language.value);

        pending = fetch(url, { headers: { Accept: 'application/json' } })
            .then(async (response) => {
                const result = await response.json();
                if (requestId !== revision) return;

                if (response.ok || response.status === 409) {
                    slug.value = result.slug;
                    showError(result.error || '');
                } else if (response.status === 422) {
                    showError(result.errors?.slug || result.errors?.[sourceField] || result.detail || adminMessage('slug_invalid'));
                } else {
                    showError(adminMessage('slug_unavailable'), false);
                }
            })
            .catch(() => {
                if (requestId === revision) showError(adminMessage('slug_unavailable'), false);
            })
            .finally(() => {
                if (requestId === revision) pending = null;
            });
    };

    source.addEventListener('input', clearCheck);
    language?.addEventListener('change', () => {
        clearCheck();
        checkSlug(automatic ? '' : slug.value.trim());
    });
    source.addEventListener('blur', () => {
        const current = source.value.trim();
        if (current === lastSource && slug.value.trim()) return;
        lastSource = current;
        checkSlug(automatic ? '' : slug.value.trim());
    });

    slug.addEventListener('input', () => {
        automatic = slug.value.trim() === '';
        clearCheck();
    });
    slug.addEventListener('blur', () => {
        checkSlug(slug.value.trim());
    });

    form.addEventListener('submit', async (event) => {
        if (!pending && !waitingToSubmit) return;
        event.preventDefault();
        if (waitingToSubmit) return;
        waitingToSubmit = true;
        while (pending) await pending;
        waitingToSubmit = false;
        form.requestSubmit(event.submitter ?? undefined);
    });
});

document.addEventListener('change', (e) => {
    const input = e.target.closest('[data-image-input]');
    if (!input) return;

    const field = input.closest('[data-image-field]');
    const preview = field?.querySelector('[data-image-preview]');
    const placeholder = field?.querySelector('[data-image-placeholder]');
    const errorEl = field?.querySelector('[data-image-error]');

    if (errorEl) {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
    }

    const file = input.files?.[0];
    if (!file) return;

    if (file.type && !input.accept.split(',').includes(file.type)) {
        if (errorEl) {
            errorEl.textContent = adminMessage('image_format');
            errorEl.classList.remove('hidden');
        }
        input.value = '';
        return;
    }

    if (file.size > Number(input.dataset.imageMaxBytes)) {
        if (errorEl) {
            errorEl.textContent = adminMessage('image_size');
            errorEl.classList.remove('hidden');
        }
        input.value = '';
        return;
    }

    const objectUrl = URL.createObjectURL(file);
    if (preview) {
        preview.src = objectUrl;
        preview.classList.remove('hidden');
    }
    if (placeholder) {
        placeholder.classList.add('hidden');
    }
});

// ========================================================
// 3. Thêm / Xóa / Sắp xếp lên-xuống các mục trong danh sách
// ========================================================
document.addEventListener('click', (e) => {
    const removeBtn = e.target.closest('[data-remove-row]');
    if (removeBtn) {
        const row = removeBtn.closest('[data-meta-row]');
        const list = row?.closest('[data-meta-list]');
        if (!row || !list) return;
        const rows = list.querySelectorAll(':scope > [data-meta-row]');
        if (rows.length <= 1) {
            alert(adminMessage('keep_row'));
            return;
        }
        row.remove();
        reindexMetaList(list);
        markFormDirty();
        return;
    }

    const upBtn = e.target.closest('[data-move-up]');
    if (upBtn) {
        const row = upBtn.closest('[data-meta-row]');
        const prev = row?.previousElementSibling;
        if (row && prev && prev.hasAttribute('data-meta-row')) {
            row.parentElement.insertBefore(row, prev);
            reindexMetaList(row.closest('[data-meta-list]'));
            markFormDirty();
        }
        return;
    }

    const downBtn = e.target.closest('[data-move-down]');
    if (downBtn) {
        const row = downBtn.closest('[data-meta-row]');
        const next = row?.nextElementSibling;
        if (row && next && next.hasAttribute('data-meta-row')) {
            row.parentElement.insertBefore(next, row);
            reindexMetaList(row.closest('[data-meta-list]'));
            markFormDirty();
        }
        return;
    }

    const addBtn = e.target.closest('[data-add-row]');
    if (addBtn) {
        const list = addBtn.closest('[data-meta-list]');
        if (!list) return;
        const tpl = list.querySelector(':scope > template[data-meta-row-template]');
        let clone = null;
        if (tpl?.content?.firstElementChild) {
            clone = tpl.content.firstElementChild.cloneNode(true);
        } else {
            const rows = list.querySelectorAll(':scope > [data-meta-row]');
            const fallback = rows[rows.length - 1];
            if (!fallback) return;
            clone = fallback.cloneNode(true);
            clone.querySelectorAll('input[type="text"], textarea, input[data-image-hidden]').forEach((el) => { el.value = ''; });
            clone.querySelectorAll('input[type="file"]').forEach((el) => { el.value = ''; });
            clone.querySelectorAll('select').forEach((el) => { el.selectedIndex = 0; });
            clone.querySelectorAll('[data-image-preview]').forEach((img) => {
                img.src = '';
                img.classList.add('hidden');
            });
            clone.querySelectorAll('[data-image-placeholder]').forEach((ph) => {
                ph.classList.remove('hidden');
            });
        }

        list.insertBefore(clone, addBtn.parentElement);
        reindexMetaList(list);
        markFormDirty();
    }
});

function reindexMetaList(list) {
    if (!list) return;
    const listKey = list.getAttribute('data-list-key') || '';
    const escaped = listKey.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
    const nameRegex = new RegExp('^(meta_list|meta_list_files)\\[' + escaped + '\\]\\[\\d+\\]');

    const rows = list.querySelectorAll(':scope > [data-meta-row]');
    rows.forEach((row, idx) => {
        const label = row.querySelector('[data-row-label]');
        if (label) label.textContent = adminMessage('row', { number: idx + 1 });

        row.querySelectorAll('[name]').forEach((el) => {
            el.name = el.name.replace(nameRegex, '$1[' + listKey + '][' + idx + ']');
        });
    });
}

// ========================================================
// 4. Cảnh báo khi có thay đổi chưa lưu
// ========================================================
let isFormDirty = false;
const markFormDirty = () => { isFormDirty = true; };

document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-content-form]');
    if (!form) return;

    form.addEventListener('input', markFormDirty);
    form.addEventListener('change', markFormDirty);
    form.addEventListener('submit', () => { isFormDirty = false; });

    const backBtn = form.querySelector('[data-back-btn]');
    backBtn?.addEventListener('click', (e) => {
        if (isFormDirty && !confirm(adminMessage('unsaved_leave'))) {
            e.preventDefault();
        }
    });

    window.addEventListener('beforeunload', (e) => {
        if (isFormDirty) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
});


// ==========================================
// 7. Bulk Select & Delete (dùng chung cho mọi bảng Admin)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const tableWrap = document.querySelector('[data-bulk-table]');
    if (!tableWrap) return;

    const entity = tableWrap.dataset.bulkEntity || '';
    const deleteUrl = tableWrap.dataset.bulkUrl || '';
    const csrfToken = tableWrap.dataset.csrf || '';
    const selectAll = tableWrap.querySelector('[data-bulk-all]');
    const deleteBtn = document.querySelector('[data-bulk-delete-btn]');
    const countEl = document.querySelector('[data-bulk-count]');
    const totalEl = document.querySelector('[data-bulk-total]');

    const getCheckboxes = () => Array.from(tableWrap.querySelectorAll('[data-bulk-item]'));
    const getSelected = () => getCheckboxes().filter((cb) => cb.checked);

    const syncUi = () => {
        const all = getCheckboxes();
        const selected = getSelected();
        const count = selected.length;

        if (selectAll) {
            selectAll.checked = all.length > 0 && count === all.length;
            selectAll.indeterminate = count > 0 && count < all.length;
        }
        if (countEl) countEl.textContent = String(count);
        if (deleteBtn) deleteBtn.classList.toggle('hidden', count === 0);
    };

    selectAll?.addEventListener('change', () => {
        const checked = selectAll.checked;
        getCheckboxes().forEach((cb) => { cb.checked = checked; });
        syncUi();
    });

    tableWrap.addEventListener('change', (e) => {
        if (e.target.matches('[data-bulk-item]')) {
            syncUi();
        }
    });

    deleteBtn?.addEventListener('click', async () => {
        const selected = getSelected();
        if (!selected.length || !deleteUrl || !entity) return;

        if (!window.confirm(adminMessage('confirm_delete', { count: selected.length }))) {
            return;
        }

        const ids = selected.map((cb) => Number(cb.value)).filter((n) => n > 0);
        deleteBtn.disabled = true;

        try {
            const res = await fetch(deleteUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ entity, ids }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || adminMessage('delete_failed'));
            }

            if (tableWrap.hasAttribute('data-bulk-reload')) {
                window.location.reload();
                return;
            }

            selected.forEach((cb) => cb.closest('tr')?.remove());
            if (totalEl) {
                const current = parseInt(totalEl.textContent || '0', 10) || 0;
                totalEl.textContent = String(Math.max(0, current - (data.deleted || selected.length)));
            }
            syncUi();
        } catch (err) {
            window.alert(err.message || adminMessage('delete_network'));
        } finally {
            deleteBtn.disabled = false;
        }
    });
});


// ==========================================
// 8. Lọc dropdown danh mục theo ngôn ngữ đang chọn
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const langSelect = document.querySelector('select[name="language_code"]');
    if (!langSelect) return;

    const filterCategoryOptions = () => {
        const lang = langSelect.value;
        document.querySelectorAll('select').forEach((select) => {
            const options = select.querySelectorAll('option[data-option-lang]');
            if (!options.length) return;

            options.forEach((opt) => {
                const match = !lang || opt.dataset.optionLang === lang;
                opt.hidden = !match;
                opt.disabled = !match;
            });

            const current = select.selectedOptions[0];
            if (current && current.dataset.optionLang && current.dataset.optionLang !== lang) {
                select.value = '';
            }
        });
    };

    filterCategoryOptions();
    langSelect.addEventListener('change', filterCategoryOptions);
});
