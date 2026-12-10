// ========================================================
// 1. Tìm nhanh mục nội dung trên trang danh sách
// ========================================================
document.addEventListener('input', (e) => {
    const search = e.target.closest('[data-content-search]');
    if (!search) return;

    const q = search.value.trim().toLowerCase();
    document.querySelectorAll('[data-content-row]').forEach((row) => {
        const text = (row.getAttribute('data-search-text') || '').toLowerCase();
        row.style.display = text.includes(q) ? '' : 'none';
    });
});

// ========================================================
// 2. Xem trước ảnh ngay lập tức & kiểm tra định dạng / 5MB
// ========================================================
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/svg+xml', 'image/gif'];
const MAX_SIZE_BYTES = 5 * 1024 * 1024;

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
    formError.textContent = problem.detail || 'Dữ liệu không hợp lệ.';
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
        showProblemDetails(form, { detail: 'Không thể kết nối đến máy chủ.' });
    } finally {
        if (submit) submit.disabled = false;
    }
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

    if (!ALLOWED_TYPES.includes(file.type)) {
        if (errorEl) {
            errorEl.textContent = 'Định dạng ảnh không hợp lệ. Vui lòng chọn JPG, PNG, WebP, SVG hoặc GIF.';
            errorEl.classList.remove('hidden');
        }
        input.value = '';
        return;
    }

    if (file.size > MAX_SIZE_BYTES) {
        if (errorEl) {
            errorEl.textContent = 'Dung lượng ảnh vượt quá 5MB. Vui lòng chọn ảnh nhẹ hơn.';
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
            alert('Cần giữ lại ít nhất 1 mục.');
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
        const rows = list.querySelectorAll(':scope > [data-meta-row]');
        const template = rows[rows.length - 1];
        if (!template) return;

        const clone = template.cloneNode(true);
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
        if (label) label.textContent = 'Mục #' + (idx + 1);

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
        if (isFormDirty && !confirm('Bạn có thay đổi chưa được lưu. Bạn có chắc chắn muốn quay lại không?')) {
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
