<?php
$total = count($categoryGroups);
$unitLabel = $t('admin.category_unit');
$categoryBaseUrl = APP_URL . ($categoryBasePath ?? '/admin/categories');
$createUrl = $categoryBaseUrl . '/create';
$createLabel = $t('admin.add_category');
$isProductCategory = ($categoryBulkEntity ?? 'categories') === 'categories';
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto"
    data-bulk-table data-bulk-reload
    data-bulk-entity="<?= e($categoryBulkEntity ?? 'categories') ?>"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-csrf="<?= e($csrfToken) ?>">
    <table class="admin-table">
        <thead>
            <tr>
                <th class="w-10">
                    <input type="checkbox" data-bulk-all aria-label="<?= e($t('admin.select_all')) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                </th>
                <th>ID</th>
                <th><?= e($t('admin.image')) ?></th>
                <th><?= e($t('admin.category_name')) ?></th>
                <th>Slug</th>
                <th><?= e($t('translation.language')) ?></th>
                <th class="text-right"><?= e($t('admin.actions')) ?></th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($categoryGroups as $groupId => $variants): ?>
                <?php
                $localized = [];
                foreach ($variants as $entry) {
                    $localized[$entry['node']->languageCode] = $entry;
                }
                $repEntry = $localized[RequestLanguage::DEFAULT] ?? $variants[0];
                $rep = $repEntry['node'];
                $repDepth = (int) $repEntry['depth'];
                ?>
                <tr>
                    <td>
                        <input type="checkbox" data-bulk-item value="<?= (int) $rep->id ?>" aria-label="<?= e($t('admin.select_category', ['id' => $rep->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                    </td>
                    <td>#<?= (int) $groupId ?></td>
                    <td>
                        <img src="<?= e($rep->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                    </td>
                    <td class="font-semibold text-dark"><?= e(str_repeat('— ', $repDepth) . $rep->name) ?></td>
                    <td class="text-paragraph"><?= e($rep->slug) ?></td>
                    <td class="whitespace-nowrap">
                        <div class="inline-flex flex-wrap gap-1">
                            <?php foreach (array_keys($localized) as $langCode): ?>
                                <span class="px-2 py-0.5 rounded bg-surface text-xs font-semibold text-dark uppercase">
                                    <?= e($langCode) ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </td>
                    <td class="text-right whitespace-nowrap">
                        <?php
                        $editUrl = $categoryBaseUrl . '/edit/' . (int) $rep->id;
                        $deleteUrl = $categoryBaseUrl . '/delete/' . (int) $rep->id;
                        $deleteConfirm = $isProductCategory
                            ? 'Xóa cả nhóm danh mục này (mọi bản dịch) và toàn bộ sản phẩm bên trong?'
                            : 'Xóa cả nhóm danh mục này (mọi bản dịch)?';
                        require VIEWS_PATH . '/admin/_components/table_actions.php';
                        ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
