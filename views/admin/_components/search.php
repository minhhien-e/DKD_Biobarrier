<?php
/** @var string $searchTerm */
/** @var string $searchLabel */
$searchPath = APP_URL . normalize_request_path();
$selectedFilter = $listFilter['selected'] ?? null;
?>
<form method="GET" action="<?= e($searchPath) ?>" role="search" class="admin-search">
    <input type="search" name="q" value="<?= e($searchTerm) ?>" placeholder="<?= e($searchLabel) ?>"
        aria-label="<?= e($searchLabel) ?>" class="admin-input admin-search-input">
    <?php if (isset($listFilter)): ?>
        <select name="<?= e($listFilter['name']) ?>" aria-label="<?= e($listFilter['label']) ?>"
            class="admin-input admin-search-select" data-admin-auto-filter>
            <option value=""><?= e($listFilter['label']) ?> · Tất cả</option>
            <?php if ($selectedFilter !== null && !isset($listFilter['options'][$selectedFilter])): ?>
                <option value="<?= (int) $selectedFilter ?>" selected>Mục đã chọn không còn khả dụng</option>
            <?php endif; ?>
            <?php foreach ($listFilter['options'] as $id => $label): ?>
                <option value="<?= (int) $id ?>" <?= $selectedFilter === (int) $id ? 'selected' : '' ?>>
                    <?= e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
    <?php endif; ?>
    <button type="submit" class="admin-btn-ghost">Tìm</button>
    <?php if ($searchTerm !== '' || $selectedFilter !== null): ?>
        <a href="<?= e($searchPath) ?>" class="admin-btn-ghost">Xóa lọc</a>
    <?php endif; ?>
</form>
