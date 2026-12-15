(() => {
    const container = document.querySelector('[data-product-flags-batch]');
    const statusEl = document.querySelector('[data-batch-status]');
    if (!container) return;

    const batchUrl = container.dataset.batchUrl;
    const groupActiveUrl = container.dataset.groupActiveUrl;
    const reorderUrl = container.dataset.reorderUrl;
    const csrfToken = container.dataset.csrf;
    const queue = new Map();
    let timer = null;
    let saving = false;

    let toastTimer = null;
    const setStatus = (text, isError = false, loading = false) => {
        if (!statusEl) return;
        window.clearTimeout(toastTimer);
        const icon = loading ? '⏳' : (isError ? '✕' : '✓');
        statusEl.textContent = `${icon} ${text}`;
        statusEl.classList.remove('hidden', 'is-error', 'is-loading');
        if (isError) statusEl.classList.add('is-error');
        else if (loading) statusEl.classList.add('is-loading');

        if (!loading) {
            toastTimer = window.setTimeout(() => {
                statusEl.classList.add('hidden');
            }, 3000);
        }
    };

    const postJson = async (url, payload) => {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-Token': csrfToken,
                'Accept': 'application/json',
            },
            body: JSON.stringify(payload),
        });
        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.message || 'Cập nhật thất bại.');
        }
        return data;
    };

    // 1. Batch update tags (toggle chips)
    const flushFlags = async () => {
        if (saving || queue.size === 0) return;
        saving = true;
        const items = Array.from(queue.values());
        queue.clear();
        setStatus(adminMessage('saving_products', { count: items.length }), false, true);

        try {
            const data = await postJson(batchUrl, { items });
            setStatus(data.message || adminMessage('saved'));
        } catch (err) {
            setStatus(err.message || adminMessage('update_network'), true);
        } finally {
            saving = false;
            if (queue.size) flushFlags();
        }
    };

    container.addEventListener('change', (event) => {
        const input = event.target.closest('[data-flag-input]');
        if (!input) return;

        input.closest('.admin-tag-chip')?.classList.toggle('is-checked', input.checked);

        const row = input.closest('[data-product-row]');
        const id = Number(row?.dataset.productRow || 0);
        if (!id) return;

        const tags = Array.from(row.querySelectorAll('[data-flag-input]:checked'))
            .map((cb) => cb.dataset.flagInput)
            .filter(Boolean);

        queue.set(id, { id, tags });
        window.clearTimeout(timer);
        timer = window.setTimeout(flushFlags, 400);
    });

    // 2. Toggle product group active status
    container.addEventListener('click', async (event) => {
        const btn = event.target.closest('[data-group-active-toggle]');
        if (!btn || !groupActiveUrl) return;

        event.preventDefault();
        event.stopPropagation();

        const groupId = Number(btn.dataset.groupId || 0);
        const nextActive = btn.dataset.active === '1' ? 0 : 1;
        if (!groupId) return;

        btn.disabled = true;
        try {
            const data = await postJson(groupActiveUrl, { group_id: groupId, is_active: nextActive });
            const isActive = Number(data.is_active) === 1;
            const tooltip = isActive ? 'Đang hiển thị — bấm để ẩn' : 'Đang ẩn — bấm để hiện';
            btn.dataset.active = isActive ? '1' : '0';
            btn.classList.toggle('is-active', isActive);
            btn.title = tooltip;
            btn.setAttribute('aria-label', tooltip);
            btn.querySelector('[data-eye-open]')?.classList.toggle('hidden', !isActive);
            btn.querySelector('[data-eye-closed]')?.classList.toggle('hidden', isActive);
            btn.closest('[data-product-group]')?.classList.toggle('opacity-60', !isActive);
            setStatus(data.message || 'Đã cập nhật.');
        } catch (err) {
            setStatus(err.message || 'Lỗi kết nối.', true);
        } finally {
            btn.disabled = false;
        }
    });

    // 3. Reorder product groups (Drag & Drop + direct number input)
    const tbody = container.querySelector('[data-sortable-tbody]');
    if (!tbody || !reorderUrl) return;

    const saveOrderList = async (orders) => {
        if (!orders.length) return;
        setStatus('Đang lưu vị trí...', false, true);
        try {
            const data = await postJson(reorderUrl, { orders });
            setStatus(data.message || 'Đã lưu vị trí.');
        } catch (err) {
            setStatus(err.message || 'Lỗi lưu vị trí.', true);
        }
    };

    const reindexAndSave = () => {
        const orders = [];
        Array.from(tbody.querySelectorAll('tr[data-product-group]')).forEach((row, index) => {
            const groupId = Number(row.dataset.productGroup || 0);
            const newOrder = index + 1;
            const input = row.querySelector('[data-sort-input]');
            const oldOrder = input ? parseInt(input.dataset.prevOrder ?? input.value ?? '0', 10) : -1;
            if (input) {
                input.value = String(newOrder);
                input.dataset.prevOrder = String(newOrder);
            }
            if (groupId > 0 && oldOrder !== newOrder) {
                orders.push({ group_id: groupId, sort_order: newOrder });
            }
        });
        saveOrderList(orders);
    };

    Array.from(tbody.querySelectorAll('tr[data-product-group]')).forEach((row) => {
        const input = row.querySelector('[data-sort-input]');
        if (input) input.dataset.prevOrder = input.value;
    });

    // 3a. Direct number input (clamped strictly to 1..N)
    tbody.addEventListener('change', (event) => {
        const input = event.target.closest('[data-sort-input]');
        if (!input) return;

        const row = input.closest('tr[data-product-group]');
        const rows = Array.from(tbody.querySelectorAll('tr[data-product-group]'));
        const maxPos = rows.length;
        if (!row || maxPos === 0) return;

        const raw = parseInt(input.value || '', 10);
        const currentIndex = rows.indexOf(row);
        const targetPos = Number.isNaN(raw)
            ? currentIndex + 1
            : Math.min(maxPos, Math.max(1, raw));

        if (targetPos - 1 !== currentIndex) {
            const remaining = rows.filter((r) => r !== row);
            const refNode = remaining[targetPos - 1] || null;
            tbody.insertBefore(row, refNode);
        }

        reindexAndSave();
    });

    // 3b. HTML5 Drag & Drop
    let draggingRow = null;

    tbody.addEventListener('dragstart', (event) => {
        if (event.target.closest('input, button, a, label')) {
            event.preventDefault();
            return;
        }
        const row = event.target.closest('tr[data-product-group]');
        if (!row) return;
        draggingRow = row;
        row.classList.add('admin-row-dragging');
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', row.dataset.productGroup || '');
    });

    tbody.addEventListener('dragover', (event) => {
        if (!draggingRow) return;
        event.preventDefault();
        const target = event.target.closest('tr[data-product-group]');
        if (!target || target === draggingRow) return;

        tbody.querySelectorAll('.admin-row-dragover').forEach((el) => el.classList.remove('admin-row-dragover'));
        target.classList.add('admin-row-dragover');

        const rect = target.getBoundingClientRect();
        const after = event.clientY > rect.top + rect.height / 2;
        tbody.insertBefore(draggingRow, after ? target.nextSibling : target);
    });

    tbody.addEventListener('dragend', () => {
        if (!draggingRow) return;
        draggingRow.classList.remove('admin-row-dragging');
        tbody.querySelectorAll('.admin-row-dragover').forEach((el) => el.classList.remove('admin-row-dragover'));
        draggingRow = null;

        reindexAndSave();
    });
})();
