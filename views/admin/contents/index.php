<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
    <p class="m-0 text-sm text-paragraph">
        Tổng cộng: <strong class="text-dark"><?= count($sections) ?></strong> mục nội dung
    </p>

    <div class="w-full sm:w-72">
        <input type="search"
            data-content-search
            placeholder="Tìm nhanh mục nội dung..."
            aria-label="Tìm nhanh mục nội dung"
            class="admin-input">
    </div>
</div>

<div class="admin-card overflow-x-auto">
    <table class="admin-table">
        <thead>
            <tr>
                <th>Tên mục nội dung</th>
                <th>Trạng thái</th>
                <th>Cập nhật gần nhất</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($sections as $sec): ?>
                <?php
                $key = $sec['section_key'];
                $schema = $schemas[$key];
                $label = $schema['label'];
                $previewUrl = APP_URL . $schema['previewUrl'];
                $isVisible = (int) $sec['is_visible'] === 1;
                ?>
                <tr data-content-row data-search-text="<?= e(mb_strtolower($label, 'UTF-8')) ?>">
                    <td class="font-semibold text-dark"><?= e($label) ?></td>
                    <td class="whitespace-nowrap">
                        <form action="<?= APP_URL ?>/admin/contents/toggle/<?= e($key) ?>" method="POST" class="inline">
                            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                            <button type="submit"
                                title="Nhấn để chuyển trạng thái hiển thị"
                                class="px-3 py-1 rounded-full text-xs font-semibold border-0 cursor-pointer transition <?= $isVisible ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-gray-200 text-gray-700 hover:bg-gray-300' ?>">
                                <?= $isVisible ? 'Đang hiển thị' : 'Đang ẩn' ?>
                            </button>
                        </form>
                    </td>
                    <td class="text-paragraph whitespace-nowrap"><?= e($sec['updated_at']) ?></td>
                    <td class="text-right whitespace-nowrap">
                        <a href="<?= e($previewUrl) ?>" target="_blank" class="admin-btn-ghost text-xs px-3 py-1.5 mr-2 no-underline">
                            Xem trước ↗
                        </a>
                        <a href="<?= APP_URL ?>/admin/contents/edit/<?= e($key) ?>" class="admin-btn-primary text-xs px-3.5 py-1.5 no-underline">
                            Chỉnh sửa
                        </a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
