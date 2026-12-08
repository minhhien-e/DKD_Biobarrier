<div class="flex justify-between items-center mb-6">
    <p class="m-0 text-sm">Tổng cộng: <strong><?= count($products) ?></strong> sản phẩm</p>
    <a href="<?= APP_URL ?>/admin/products/create"
        class="px-4 py-2.5 rounded-lg bg-secondary text-white text-sm font-semibold no-underline hover:opacity-90">
        + Thêm sản phẩm
    </a>
</div>

<div class="bg-white rounded-xl border border-border overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-surface border-b border-border text-dark">
            <tr>
                <th class="px-4 py-3">ID</th>
                <th class="px-4 py-3">Ảnh</th>
                <th class="px-4 py-3">Tên sản phẩm</th>
                <th class="px-4 py-3">Giá</th>
                <th class="px-4 py-3">Nhãn</th>
                <th class="px-4 py-3 text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <?php foreach ($products as $prod): ?>
                <tr>
                    <td class="px-4 py-3"><?= (int) $prod->id ?></td>
                    <td class="px-4 py-3">
                        <img src="<?= e($prod->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="px-4 py-3 font-semibold text-dark"><?= e($prod->name) ?></td>
                    <td class="px-4 py-3 font-semibold text-secondary"><?= e($prod->getFormattedPrice()) ?></td>
                    <td class="px-4 py-3">
                        <?php if ($prod->isHot): ?>
                            <span class="px-2 py-0.5 rounded bg-secondary text-white text-xs font-semibold mr-1">HOT</span>
                        <?php endif; ?>
                        <?php if ($prod->isNew): ?>
                            <span class="px-2 py-0.5 rounded bg-primary text-white text-xs font-semibold">NEW</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="<?= APP_URL ?>/admin/products/edit/<?= (int) $prod->id ?>"
                            class="px-3 py-1.5 rounded bg-primary/15 text-secondary font-semibold no-underline mr-2">Sửa</a>
                        <form action="<?= APP_URL ?>/admin/products/delete/<?= (int) $prod->id ?>" method="POST" class="inline"
                            onsubmit="return confirm('Xóa sản phẩm này?')">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded bg-red-100 text-red-700 font-semibold border-0 cursor-pointer">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
