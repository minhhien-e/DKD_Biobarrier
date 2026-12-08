<div class="flex justify-between items-center mb-6">
    <p class="m-0 text-sm">Tổng cộng: <strong><?= count($categories) ?></strong> danh mục</p>
    <a href="<?= APP_URL ?>/admin/categories/create"
        class="px-4 py-2.5 rounded-lg bg-secondary text-white text-sm font-semibold no-underline hover:opacity-90">
        + Thêm danh mục
    </a>
</div>

<div class="bg-white rounded-xl border border-border overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-surface border-b border-border text-dark">
            <tr>
                <th class="px-4 py-3">ID</th>
                <th class="px-4 py-3">Ảnh</th>
                <th class="px-4 py-3">Tên danh mục</th>
                <th class="px-4 py-3">Slug</th>
                <th class="px-4 py-3 text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td class="px-4 py-3"><?= (int) $cat->id ?></td>
                    <td class="px-4 py-3">
                        <img src="<?= e($cat->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="px-4 py-3 font-semibold text-dark"><?= e($cat->name) ?></td>
                    <td class="px-4 py-3 text-paragraph"><?= e($cat->slug) ?></td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="<?= APP_URL ?>/admin/categories/edit/<?= (int) $cat->id ?>"
                            class="px-3 py-1.5 rounded bg-primary/15 text-secondary font-semibold no-underline mr-2">Sửa</a>
                        <form action="<?= APP_URL ?>/admin/categories/delete/<?= (int) $cat->id ?>" method="POST" class="inline"
                            onsubmit="return confirm('Xóa danh mục này?')">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded bg-red-100 text-red-700 font-semibold border-0 cursor-pointer">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
