<div class="flex justify-between items-center mb-6">
    <p class="m-0 text-sm">Tổng cộng: <strong><?= count($reviews) ?></strong> đánh giá</p>
    <a href="<?= APP_URL ?>/admin/reviews/create"
        class="px-4 py-2.5 rounded-lg bg-secondary text-white text-sm font-semibold no-underline hover:opacity-90">
        + Thêm đánh giá
    </a>
</div>

<div class="bg-white rounded-xl border border-border overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-surface border-b border-border text-dark">
            <tr>
                <th class="px-4 py-3">ID</th>
                <th class="px-4 py-3">Avatar</th>
                <th class="px-4 py-3">Khách hàng</th>
                <th class="px-4 py-3">Nội dung</th>
                <th class="px-4 py-3">Sao</th>
                <th class="px-4 py-3 text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <?php foreach ($reviews as $rv): ?>
                <tr>
                    <td class="px-4 py-3"><?= (int) $rv->id ?></td>
                    <td class="px-4 py-3">
                        <img src="<?= e($rv->avatar) ?>" alt="" class="w-10 h-10 rounded-full object-cover block" width="40" height="40">
                    </td>
                    <td class="px-4 py-3 whitespace-nowrap">
                        <strong class="text-dark"><?= e($rv->author) ?></strong><br>
                        <span class="text-xs text-secondary"><?= e($rv->customer_type) ?></span>
                    </td>
                    <td class="px-4 py-3 max-w-md text-paragraph"><?= e($rv->content) ?></td>
                    <td class="px-4 py-3 font-bold text-secondary"><?= (int) $rv->rating ?> ★</td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="<?= APP_URL ?>/admin/reviews/edit/<?= (int) $rv->id ?>"
                            class="px-3 py-1.5 rounded bg-primary/15 text-secondary font-semibold no-underline mr-2">Sửa</a>
                        <form action="<?= APP_URL ?>/admin/reviews/delete/<?= (int) $rv->id ?>" method="POST" class="inline"
                            onsubmit="return confirm('Xóa đánh giá này?')">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded bg-red-100 text-red-700 font-semibold border-0 cursor-pointer">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
