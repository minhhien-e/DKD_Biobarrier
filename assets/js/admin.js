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
    form.querySelectorAll('[aria-invalid="true"]').forEach(input => input.removeAttribute('aria-invalid'));
    formError.setAttribute('role', 'alert');
    formError.tabIndex = -1;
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
    if (form.hasAttribute('data-async-save')) {
        (form.querySelector('[aria-invalid="true"]') || formError).focus();
    }
}

document.addEventListener('submit', async (event) => {
    if (event.defaultPrevented) return;
    const form = event.target.closest('form[enctype="multipart/form-data"], form[data-async-save]');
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

        const html = await response.text();
        const doc = new DOMParser().parseFromString(html, 'text/html');
        const flashToast = doc.querySelector('[data-flash-toast]');
        if (flashToast) {
            sessionStorage.setItem('admin_flash_toast', JSON.stringify({
                text: flashToast.textContent.trim(),
                isError: flashToast.classList.contains('is-error'),
            }));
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
// 8. Lọc danh mục theo ngôn ngữ & tìm kiếm nhanh trong danh mục chọn nhiều
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const langSelect = document.querySelector('select[name="language_code"]');
    const normalizeText = (str) => String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .trim();

    const syncPickers = () => {
        const lang = langSelect?.value || '';

        if (langSelect) {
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
        }

        document.querySelectorAll('[data-category-picker]').forEach((picker) => {
            const searchInput = picker.querySelector('[data-category-search]');
            const emptyEl = picker.querySelector('[data-category-empty]');
            const countEl = picker.querySelector('[data-category-count]');
            const query = normalizeText(searchInput?.value || '');
            let visibleCount = 0;
            let checkedCount = 0;

            picker.querySelectorAll('[data-option-lang]').forEach((item) => {
                const langMatch = !lang || item.dataset.optionLang === lang;
                const label = normalizeText(item.dataset.optionLabel || item.textContent || '');
                const searchMatch = !query || label.includes(query);
                const cb = item.querySelector('input[type="checkbox"]');

                if (cb) {
                    cb.disabled = !langMatch;
                    if (!langMatch) cb.checked = false;
                    if (cb.checked) checkedCount++;
                }

                const visible = langMatch && searchMatch;
                item.hidden = !visible;
                if (visible) visibleCount++;
            });

            if (emptyEl) emptyEl.classList.toggle('hidden', visibleCount > 0);
            if (countEl) countEl.textContent = checkedCount > 0 ? `Đã chọn: ${checkedCount}` : '';
        });
    };

    syncPickers();
    langSelect?.addEventListener('change', syncPickers);

    document.querySelectorAll('[data-category-picker]').forEach((picker) => {
        picker.querySelector('[data-category-search]')?.addEventListener('input', syncPickers);
        picker.addEventListener('change', (e) => {
            if (e.target.matches('input[type="checkbox"]')) {
                syncPickers();
            }
        });
    });
});


// ==========================================
// 9. Thư viện ảnh sản phẩm trực quan (preview & xóa ảnh)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const picker = document.querySelector('[data-gallery-picker]');
    if (!picker) return;

    const grid = picker.querySelector('[data-gallery-grid]');
    const hiddenInput = picker.querySelector('[data-gallery-hidden]');
    const fileInput = picker.querySelector('[data-gallery-input]');

    const syncHidden = () => {
        if (!hiddenInput || !grid) return;
        const urls = Array.from(grid.querySelectorAll('[data-gallery-item]'))
            .map((el) => el.getAttribute('data-gallery-item'))
            .filter(Boolean);
        hiddenInput.value = urls.join('\n');
    };

    grid?.addEventListener('click', (e) => {
        const btn = e.target.closest('[data-gallery-remove]');
        if (!btn) return;
        btn.closest('[data-gallery-item]')?.remove();
        syncHidden();
    });

    fileInput?.addEventListener('change', () => {
        if (!grid) return;
        grid.querySelectorAll('[data-gallery-preview-new]').forEach((el) => el.remove());

        Array.from(fileInput.files || []).forEach((file) => {
            if (!file.type.startsWith('image/')) return;
            const url = URL.createObjectURL(file);
            const card = document.createElement('div');
            card.setAttribute('data-gallery-preview-new', '1');
            card.className = 'relative aspect-square rounded-lg border-2 border-secondary bg-white overflow-hidden';
            card.innerHTML = `
                <img src="${url}" alt="" class="w-full h-full object-cover block">
                <span class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded bg-secondary text-white text-[10px] font-bold uppercase">Mới</span>
            `;
            grid.appendChild(card);
        });
    });
});


// ==========================================
// 10. Tự động định dạng số tiền theo ngôn ngữ (VI: VNĐ, EN: USD, JA: JPY)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const langSelect = document.querySelector('select[name="language_code"]');

    const formatCurrency = (raw, cfg) => {
        const value = String(raw || '');
        if (cfg.decimals === 0) {
            const digits = value.replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
            if (!digits) return '';
            return digits.replace(/\B(?=(\d{3})+(?!\d))/g, cfg.thousands_sep);
        }

        const sep = cfg.decimal_sep;
        const clean = value.replace(new RegExp(`[^\\d${sep === '.' ? '\\.' : sep}]`, 'g'), '');
        const sepIndex = clean.indexOf(sep);
        const rawInt = sepIndex >= 0 ? clean.slice(0, sepIndex) : clean;
        const rawDec = sepIndex >= 0 ? clean.slice(sepIndex + 1).replace(/\D+/g, '').slice(0, cfg.decimals) : null;

        const intDigits = rawInt.replace(/\D+/g, '').replace(/^0+(?=\d)/, '');
        if (!intDigits && rawDec === null) return '';

        const formattedInt = (intDigits || '0').replace(/\B(?=(\d{3})+(?!\d))/g, cfg.thousands_sep);
        return rawDec !== null ? `${formattedInt}${sep}${rawDec}` : formattedInt;
    };

    const normalizeForSubmit = (raw, cfg) => {
        const stripped = String(raw || '').split(cfg.thousands_sep).join('').trim();
        if (cfg.decimals === 0) {
            return stripped.replace(/\D+/g, '') || '0';
        }
        const normalized = cfg.decimal_sep !== '.' ? stripped.replace(cfg.decimal_sep, '.') : stripped;
        const parts = normalized.replace(/[^\d.]/g, '').split('.');
        if (!parts[0] && !parts[1]) return '0';
        return parts.length > 1 ? `${parts[0] || '0'}.${parts[1].slice(0, cfg.decimals)}` : parts[0];
    };

    const getCfgFor = (input) => {
        let map = {};
        try {
            map = JSON.parse(input.dataset.currencyMap || '{}');
        } catch {
            map = {};
        }
        const lang = (langSelect?.value || input.dataset.currencyLang || 'vi').toLowerCase();
        return map[lang] || map.vi || { label: 'VNĐ', decimals: 0, decimal_sep: ',', thousands_sep: '.' };
    };

    const syncInputMeta = (input) => {
        const cfg = getCfgFor(input);
        input.inputMode = cfg.decimals > 0 ? 'decimal' : 'numeric';
        const fieldWrap = input.closest('div')?.parentElement;
        const unitEl = fieldWrap?.querySelector('[data-currency-unit]');
        const labelEl = fieldWrap?.querySelector('[data-currency-label]');
        if (unitEl) unitEl.textContent = cfg.label;
        if (labelEl) labelEl.textContent = cfg.label;
        if (input.value) {
            input.value = formatCurrency(input.value, cfg);
        }
    };

    document.querySelectorAll('[data-currency-input]').forEach(syncInputMeta);

    langSelect?.addEventListener('change', () => {
        document.querySelectorAll('[data-currency-input]').forEach((input) => {
            input.dataset.currencyLang = langSelect.value;
            syncInputMeta(input);
        });
    });

    document.addEventListener('input', (event) => {
        const input = event.target.closest('[data-currency-input]');
        if (!input) return;

        const cfg = getCfgFor(input);
        const pos = input.selectionStart || 0;
        const sep = cfg.decimal_sep;
        const before = input.value.slice(0, pos);
        const meaningfulBefore = cfg.decimals > 0
            ? before.replace(new RegExp(`[^\\d${sep === '.' ? '\\.' : sep}]`, 'g'), '').length
            : before.replace(/\D+/g, '').length;

        const formatted = formatCurrency(input.value, cfg);
        input.value = formatted;

        let seen = 0;
        let cursor = formatted.length;
        const matcher = cfg.decimals > 0 ? new RegExp(`[\\d${sep === '.' ? '\\.' : sep}]`) : /\d/;
        for (let i = 0; i < formatted.length; i++) {
            if (seen === meaningfulBefore) {
                cursor = i;
                break;
            }
            if (matcher.test(formatted[i])) seen++;
        }
        input.setSelectionRange(cursor, cursor);
    });

    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form');
        if (!form) return;
        form.querySelectorAll('[data-currency-input]').forEach((input) => {
            if (input.value.trim() !== '') {
                input.value = normalizeForSubmit(input.value, getCfgFor(input));
            }
        });
    }, true);
});


// ==========================================
// 11. Dropdown lọc danh mục có ô tìm kiếm (Searchable Combobox)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const normalize = (str) => String(str || '')
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .trim();

    const boxes = document.querySelectorAll('[data-searchable-select]');
    if (!boxes.length) return;

    const closeAll = (except = null) => {
        boxes.forEach((box) => {
            if (box === except) return;
            box.querySelector('[data-combobox-panel]')?.classList.add('hidden');
            box.querySelector('[data-combobox-trigger]')?.setAttribute('aria-expanded', 'false');
        });
    };

    boxes.forEach((box) => {
        const trigger = box.querySelector('[data-combobox-trigger]');
        const panel = box.querySelector('[data-combobox-panel]');
        const search = box.querySelector('[data-combobox-search]');
        const hiddenInput = box.querySelector('[data-combobox-value]');
        const labelEl = box.querySelector('[data-combobox-label]');
        const emptyEl = box.querySelector('[data-combobox-empty]');
        const options = Array.from(box.querySelectorAll('[data-combobox-option]'));

        const filterOptions = () => {
            const q = normalize(search?.value || '');
            let visible = 0;
            options.forEach((opt) => {
                const match = !q || normalize(opt.dataset.label || opt.textContent).includes(q);
                opt.hidden = !match;
                if (match) visible++;
            });
            emptyEl?.classList.toggle('hidden', visible > 0);
        };

        trigger?.addEventListener('click', () => {
            const isHidden = panel?.classList.contains('hidden');
            closeAll(box);
            if (isHidden) {
                panel?.classList.remove('hidden');
                trigger.setAttribute('aria-expanded', 'true');
                if (search) {
                    search.value = '';
                    filterOptions();
                    search.focus();
                }
            } else {
                panel?.classList.add('hidden');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });

        search?.addEventListener('input', filterOptions);

        options.forEach((opt) => {
            opt.addEventListener('click', () => {
                if (hiddenInput) hiddenInput.value = opt.dataset.value || '';
                if (labelEl) labelEl.textContent = opt.dataset.label || '';
                panel?.classList.add('hidden');
                trigger?.setAttribute('aria-expanded', 'false');
                box.closest('form')?.requestSubmit();
            });
        });
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('[data-searchable-select]')) {
            closeAll();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') closeAll();
    });
});


// ==========================================
// 12. Hiển thị & tự ẩn Flash Toast (kể cả sau AJAX form redirect)
// ==========================================
document.addEventListener('DOMContentLoaded', () => {
    const stored = sessionStorage.getItem('admin_flash_toast');
    if (stored) {
        sessionStorage.removeItem('admin_flash_toast');
        try {
            const { text, isError } = JSON.parse(stored);
            if (text && !document.querySelector('[data-flash-toast]')) {
                const toast = document.createElement('div');
                toast.setAttribute('data-flash-toast', '');
                toast.setAttribute('role', 'status');
                toast.setAttribute('aria-live', 'polite');
                toast.className = 'admin-toast' + (isError ? ' is-error' : '');
                toast.textContent = text;
                document.body.appendChild(toast);
            }
        } catch {
            // ignore invalid JSON
        }
    }

    document.querySelectorAll('[data-flash-toast]').forEach((toast) => {
        window.setTimeout(() => toast.classList.add('hidden'), 3500);
    });

    // 13. Quản lý biến thể dung tích sản phẩm (thêm/xóa dòng)
    document.querySelectorAll('[data-variants-editor]').forEach((editor) => {
        const rowsWrap = editor.querySelector('[data-variant-rows]');
        const tpl = editor.querySelector('[data-variant-row-template]');
        const addBtn = editor.querySelector('[data-variant-add]');
        let nextIndex = rowsWrap ? rowsWrap.querySelectorAll('[data-variant-row]').length : 0;

        const pickNextUnusedCombo = (newRow) => {
            const usedSignatures = new Set();
            const activeKeys = new Set();

            rowsWrap.querySelectorAll('[data-variant-row]').forEach((row) => {
                const checked = Array.from(row.querySelectorAll('[data-variant-attr-cb]:checked'));
                if (!checked.length) return;
                const ids = checked.map((cb) => Number(cb.value)).filter((n) => n > 0).sort((a, b) => a - b);
                if (ids.length) usedSignatures.add(ids.join(','));
                checked.forEach((cb) => {
                    const key = cb.closest('[data-variant-attr-group]')?.getAttribute('data-group-key');
                    if (key) activeKeys.add(key);
                });
            });

            const allGroups = Array.from(newRow.querySelectorAll('[data-variant-attr-group]'));
            const targetGroups = activeKeys.size > 0
                ? allGroups.filter((g) => activeKeys.has(g.getAttribute('data-group-key') || ''))
                : allGroups;
            const optionLists = targetGroups
                .map((g) => Array.from(g.querySelectorAll('[data-variant-attr-cb]')).map((cb) => Number(cb.value)).filter((n) => n > 0))
                .filter((list) => list.length > 0);
            if (!optionLists.length) return null;

            let found = null;
            const dfs = (depth, current) => {
                if (found) return;
                if (depth === optionLists.length) {
                    const sig = [...current].sort((a, b) => a - b).join(',');
                    if (!usedSignatures.has(sig)) found = [...current];
                    return;
                }
                for (const id of optionLists[depth]) {
                    current.push(id);
                    dfs(depth + 1, current);
                    current.pop();
                    if (found) return;
                }
            };
            dfs(0, []);
            return found;
        };

        addBtn?.addEventListener('click', () => {
            if (!rowsWrap || !tpl) return;
            const html = tpl.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
            const temp = document.createElement('div');
            temp.innerHTML = html.trim();
            const newRow = temp.firstElementChild;
            if (!newRow) return;

            const keyOrder = Array.from(document.querySelectorAll('[data-attr-key-order-inputs] input'))
                .map((inp) => inp.value).filter(Boolean);
            const valOrder = Array.from(document.querySelectorAll('[data-attr-val-order-inputs] input'))
                .map((inp) => inp.value).filter(Boolean);
            const grid = newRow.querySelector('[data-variant-attr-list]');
            if (grid && keyOrder.length) {
                const groups = Array.from(grid.querySelectorAll('[data-variant-attr-group]'));
                groups.sort((a, b) => {
                    const ia = keyOrder.indexOf(a.dataset.groupCode || '');
                    const ib = keyOrder.indexOf(b.dataset.groupCode || '');
                    return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
                });
                const emptyEl = grid.querySelector('[data-variant-attr-empty]');
                groups.forEach((g) => (emptyEl ? grid.insertBefore(g, emptyEl) : grid.appendChild(g)));
            }
            if (grid && valOrder.length) {
                grid.querySelectorAll('[data-variant-attr-options]').forEach((wrap) => {
                    const items = Array.from(wrap.querySelectorAll('[data-variant-attr-item]'));
                    items.sort((a, b) => {
                        const ia = valOrder.indexOf(a.dataset.attrId || '');
                        const ib = valOrder.indexOf(b.dataset.attrId || '');
                        return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
                    });
                    items.forEach((it) => wrap.appendChild(it));
                });
            }

            const nextCombo = pickNextUnusedCombo(newRow);
            rowsWrap.appendChild(newRow);

            if (nextCombo) {
                const picked = new Set(nextCombo);
                newRow.querySelectorAll('[data-variant-attr-cb]').forEach((cb) => {
                    if (picked.has(Number(cb.value))) {
                        cb.checked = true;
                        cb.dispatchEvent(new Event('change', { bubbles: true }));
                    }
                });
            }
            newRow.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });

        rowsWrap?.addEventListener('click', (e) => {
            const removeVariantBtn = e.target.closest('[data-variant-remove]');
            if (removeVariantBtn) {
                removeVariantBtn.closest('[data-variant-row]')?.remove();
                return;
            }

        });
    });
});
