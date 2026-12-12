<div class="flex flex-wrap justify-between gap-3">
    <nav class="flex flex-wrap gap-2" aria-label="<?= e($t('admin.choose_page')) ?>">
        <?php foreach ($schemaPages as $key => $page): ?>
            <a class="<?= $key === $schemaPageKey ? 'admin-btn-primary' : 'admin-btn-ghost' ?>"
                <?= $key === $schemaPageKey ? 'aria-current="page"' : '' ?>
                href="<?= e(APP_URL . '/admin/schema-page/' . $key) ?>"><?= e($page['label']) ?></a>
        <?php endforeach; ?>
    </nav>
    <a class="admin-btn-ghost" href="<?= e(APP_URL . '/admin/contents/edit/' . $schemaContentKey) ?>"><?= e($t('admin.edit_schema_data')) ?></a>
</div>
<?php
$schemaAction = APP_URL . '/admin/schema-page/' . $schemaPageKey;
$metadataAction = APP_URL . '/admin/schema-page/' . $schemaPageKey . '/metadata';
require VIEWS_PATH . '/admin/_components/seo.php';
