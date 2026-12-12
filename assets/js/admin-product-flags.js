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

        const hot = row.querySelector('[data-flag-input="is_hot"]')?.checked ? 1 : 0;
        const isNew = row.querySelector('[data-flag-input="is_new"]')?.checked ? 1 : 0;

        queue.set(id, { id, is_hot: hot, is_new: isNew });
        window.clearTimeout(timer);
        timer = window.setTimeout(flush, 400);
    });
})();
