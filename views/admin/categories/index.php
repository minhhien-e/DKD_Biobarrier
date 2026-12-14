<?php
$total = count($categoryGroups);
$unitLabel = $t('admin.category_unit');
$categoryBaseUrl = APP_URL . ($categoryBasePath ?? '/admin/categories');
$createUrl = $categoryBaseUrl . '/create';
$createLabel = $t('admin.add_category');
$showVariants = ($searchTerm ?? '') !== '' || ($listFilter['selected'] ?? null) !== null;
require VIEWS_PATH . '/admin/_components/list_header.php';
?>

<div class="admin-card overflow-x-auto"
    data-bulk-table data-bulk-reload
    data-bulk-entity="<?= e($categoryBulkEntity ?? 'categories') ?>"
    data-bulk-url="<?= e(APP_URL . '/admin/api/batch-delete') ?>"
    data-csrf="<?= e($csrfToken) ?>">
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
        <details class="admin-product-group" data-category-group="<?= (int) $groupId ?>" <?= $showVariants ? 'open' : '' ?>>
            <summary class="admin-product-group-summary admin-category-group-summary">
                <span class="text-sm text-paragraph">#<?= (int) $groupId ?></span>
                <img src="<?= e($rep->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                <strong class="block text-dark"><?= e(str_repeat('— ', $repDepth) . $rep->name) ?></strong>
                <span class="text-sm text-paragraph whitespace-nowrap"><?= e($rep->slug) ?></span>
                <span class="text-sm text-paragraph whitespace-nowrap"><?= e($t('translation.group_variants', [
                    'languages' => implode(', ', array_map('strtoupper', array_keys($localized))),
                ])) ?></span>
            </summary>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th class="w-10"></th>
                        <th><?= e($t('translation.language')) ?></th>
                        <th><?= e($t('admin.image')) ?></th>
                        <th><?= e($t('admin.category_name')) ?></th>
                        <th>Slug</th>
                        <th class="text-right"><?= e($t('admin.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($variants as ['node' => $cat, 'depth' => $depth]): ?>
                        <tr>
                            <td>
                                <input type="checkbox" data-bulk-item value="<?= (int) $cat->id ?>" aria-label="<?= e($t('admin.select_category', ['id' => $cat->id])) ?>" class="w-4 h-4 accent-secondary cursor-pointer">
                            </td>
                            <td><?= e(strtoupper($cat->languageCode)) ?></td>
                            <td>
                                <img src="<?= e($cat->image) ?>" alt="" class="w-12 h-12 rounded-lg object-cover block" width="48" height="48">
                            </td>
                            <td class="font-semibold text-dark"><?= e(str_repeat('— ', $depth) . $cat->name) ?></td>
                            <td class="text-paragraph"><?= e($cat->slug) ?></td>
                            <td class="text-right whitespace-nowrap">
                                <?php
                                $editUrl = $categoryBaseUrl . '/edit/' . (int) $cat->id;
                                $deleteUrl = $categoryBaseUrl . '/delete/' . (int) $cat->id;
                                $deleteConfirm = $t('admin.delete_category');
                                require VIEWS_PATH . '/admin/_components/table_actions.php';
                                ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </details>
    <?php endforeach; ?>
</div>
