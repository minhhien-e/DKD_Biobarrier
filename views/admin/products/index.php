<?php
$total = count($products);
$unitLabel = 'sản phẩm';
$createUrl = APP_URL . '/admin/products/create';
$createLabel = '+ Thêm sản phẩm';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="mb-3 flex items-center justify-end min-h-[24px]">
    <span data-batch-status class="text-xs font-semibold text-secondary hidden" aria-live="polite"></span>
</div>

<div class="admin-card overflow-x-auto"
    data-bulk-table
    data-bulk-entity="products"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-product-flags-batch
    data-batch-url="<?= e(APP_URL . '/admin/products/batch-flags') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="Chọn tất cả" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th>Ảnh</th>
                <th>Tên sản phẩm</th>
                <th>Giá</th>
                <th>Nhãn (HOT / NEW)</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($products as $prod): ?>
                <tr data-product-row="<?= (int) $prod->id ?>">
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $prod->id ?>" aria-label="Chọn sản phẩm #<?= (int) $prod->id ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td><?= (int) $prod->id ?></td>
                    <td>
                        <img src="<?= e($prod->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="font-semibold text-dark"><?= e($prod->name) ?></td>
                    <td class="font-semibold text-secondary"><?= e($prod->getFormattedPrice()) ?></td>
                    <td class="whitespace-nowrap">
                        <div class="inline-flex items-center gap-4">
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                <input type="checkbox"
                                    data-flag-input="is_hot"
                                    <?= $prod->isHot ? 'checked' : '' ?>
                                    class="w-4 h-4 accent-secondary cursor-pointer">
                                <span>HOT</span>
                            </label>
                            <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-dark cursor-pointer select-none">
                                <input type="checkbox"
                                    data-flag-input="is_new"
                                    <?= $prod->isNew ? 'checked' : '' ?>
                                    class="w-4 h-4 accent-primary cursor-pointer">
                                <span>NEW</span>
                            </label>
                        </div>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = APP_URL . '/admin/products/edit/' . (int) $prod->id;
                        $deleteUrl = APP_URL . '/admin/products/delete/' . (int) $prod->id;
                        $deleteConfirm = 'Xóa sản phẩm này?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<script>
(() => {
    const container = document.querySelector('[data-product-flags-batch]');
    const statusEl = document.querySelector('[data-batch-status]');
    if (!container) return;

    const batchUrl = container.dataset.batchUrl;
    const csrfToken = container.dataset.csrf;
    const queue = new Map();
    let timer = null;

    const setStatus = (text, isError = false) => {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.classList.remove('hidden', 'text-secondary', 'text-red-600');
        statusEl.classList.add(isError ? 'text-red-600' : 'text-secondary');
    };

    const flush = async () => {
        if (queue.size === 0) return;
        const items = Array.from(queue.values());
        queue.clear();
        setStatus(`Đang lưu ${items.length} sản phẩm...`);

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
                throw new Error(data.message || 'Cập nhật thất bại.');
            }
            setStatus(data.message || 'Đã lưu thay đổi.');
        } catch (err) {
            setStatus(err.message || 'Lỗi kết nối khi lưu nhãn.', true);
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
</script>
