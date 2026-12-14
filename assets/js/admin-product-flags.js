(() => {
    const container = document.querySelector('[data-product-flags-batch]');
    const statusEl = document.querySelector('[data-batch-status]');
    if (!container) return;

    const batchUrl = container.dataset.batchUrl;
    const csrfToken = container.dataset.csrf;
    const queue = new Map();
    let timer = null;
    let saving = false;

    const setStatus = (text, isError = false) => {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.classList.remove('hidden', 'text-secondary', 'text-red-600');
        statusEl.classList.add(isError ? 'text-red-600' : 'text-secondary');
    };

    const flush = async () => {
        if (saving || queue.size === 0) return;
        saving = true;
        const items = Array.from(queue.values());
        queue.clear();
        setStatus(adminMessage('saving_products', { count: items.length }));

        try {
            const res = await fetch(batchUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ items }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || adminMessage('update_failed'));
            }
            setStatus(data.message || adminMessage('saved'));
        } catch (err) {
            setStatus(err.message || adminMessage('update_network'), true);
        } finally {
            saving = false;
            if (queue.size) flush();
        }
    };

    container.addEventListener('change', (event) => {
        const input = event.target.closest('[data-flag-input]');
        if (!input) return;

        const row = input.closest('[data-product-row]');
        const id = Number(row?.dataset.productRow || 0);
        if (!id) return;

        const tags = Array.from(row.querySelectorAll('[data-flag-input]:checked'))
            .map((cb) => cb.dataset.flagInput)
            .filter(Boolean);

        queue.set(id, { id, tags });
        window.clearTimeout(timer);
        timer = window.setTimeout(flush, 400);
    });

    const groupActiveUrl = container.dataset.groupActiveUrl;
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
            const res = await fetch(groupActiveUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken,
                    'Accept': 'application/json',
                },
                body: JSON.stringify({ group_id: groupId, is_active: nextActive }),
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Cập nhật thất bại.');
            }

            const isActive = Number(data.is_active) === 1;
            btn.dataset.active = isActive ? '1' : '0';
            btn.textContent = isActive ? 'Đang hiển thị' : 'Đang ẩn';
            btn.className = 'px-3 py-1 rounded-full text-xs font-semibold border-0 cursor-pointer transition whitespace-nowrap ' +
                (isActive ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-200 text-gray-700 hover:bg-gray-300');
            btn.closest('[data-product-group]')?.classList.toggle('opacity-60', !isActive);
            setStatus(data.message || 'Đã cập nhật.');
        } catch (err) {
            setStatus(err.message || 'Lỗi kết nối.', true);
        } finally {
            btn.disabled = false;
        }
    });
})();
