<?php
/** @var string $searchTerm */
/** @var string $searchLabel */
$searchPath = APP_URL . normalize_request_path();
?>
<form method="GET" action="<?= e($searchPath) ?>" role="search" class="admin-search">
    <input type="search" name="q" value="<?= e($searchTerm) ?>" placeholder="<?= e($searchLabel) ?>"
        aria-label="<?= e($searchLabel) ?>" class="admin-input admin-search-input">
    <button type="submit" class="admin-btn-ghost">Tìm</button>
    <?php if ($searchTerm !== ''): ?>
        <a href="<?= e($searchPath) ?>" class="admin-btn-ghost">Xóa lọc</a>
    <?php endif; ?>
</form>
