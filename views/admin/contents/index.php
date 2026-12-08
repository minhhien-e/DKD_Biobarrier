<div class="bg-white rounded-xl border border-border overflow-x-auto">
    <table class="w-full text-left border-collapse text-sm">
        <thead class="bg-surface border-b border-border text-dark">
            <tr>
                <th class="px-4 py-3">Key</th>
                <th class="px-4 py-3">Tên mục nội dung</th>
                <th class="px-4 py-3">Cập nhật lần cuối</th>
                <th class="px-4 py-3 text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-border">
            <?php foreach ($sections as $sec): ?>
                <?php $key = $sec['section_key']; ?>
                <tr>
                    <td class="px-4 py-3 font-mono text-xs text-secondary"><?= e($key) ?></td>
                    <td class="px-4 py-3 font-semibold text-dark"><?= e($labels[$key] ?? $key) ?></td>
                    <td class="px-4 py-3 text-paragraph"><?= e($sec['updated_at']) ?></td>
                    <td class="px-4 py-3 text-right">
                        <a href="<?= APP_URL ?>/admin/contents/edit/<?= e($key) ?>"
                            class="px-3 py-1.5 rounded bg-primary/15 text-secondary font-semibold no-underline">Chỉnh sửa</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
