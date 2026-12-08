<div class="flex justify-between items-center mb-6">
    <p class="m-0 text-sm">Tổng cộng: <strong><?= count($newsList) ?></strong> bài viết</p>
    <a href="<?= APP_URL ?>/admin/news/create"
        class="px-4 py-2.5 rounded-lg bg-secondary text-white text-sm font-semibold no-underline hover:opacity-90">
        + Thêm bài viết
    </a>
</div>

<div class="bg-white rounded-xl border border-border overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-surface border-b border-border text-dark">
            <tr>
                <th class="px-4 py-3">ID</th>
                <th class="px-4 py-3">Ảnh</th>
                <th class="px-4 py-3">Tiêu đề</th>
                <th class="px-4 py-3">Ngày / Địa điểm</th>
                <th class="px-4 py-3 text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <?php foreach ($newsList as $item): ?>
                <tr>
                    <td class="px-4 py-3"><?= (int) $item->id ?></td>
                    <td class="px-4 py-3">
                        <img src="<?= e($item->image) ?>" alt="" class="w-14 h-10 rounded-lg object-cover block" width="56" height="40">
                    </td>
                    <td class="px-4 py-3 font-semibold text-dark max-w-md"><?= e($item->title) ?></td>
                    <td class="px-4 py-3 text-paragraph whitespace-nowrap">
                        <?= e($item->publishedAt) ?><br>
                        <span class="text-xs"><?= e($item->location) ?></span>
                    </td>
                    <td class="px-4 py-3 text-right whitespace-nowrap">
                        <a href="<?= APP_URL ?>/admin/news/edit/<?= (int) $item->id ?>"
                            class="px-3 py-1.5 rounded bg-primary/15 text-secondary font-semibold no-underline mr-2">Sửa</a>
                        <form action="<?= APP_URL ?>/admin/news/delete/<?= (int) $item->id ?>" method="POST" class="inline"
                            onsubmit="return confirm('Xóa bài viết này?')">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit" class="px-3 py-1.5 rounded bg-red-100 text-red-700 font-semibold border-0 cursor-pointer">Xóa</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
