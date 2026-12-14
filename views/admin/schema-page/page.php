<?php
$langQuery = $schemaLanguage === RequestLanguage::DEFAULT ? '' : '?lang=' . rawurlencode($schemaLanguage);
?>
<div class="flex flex-wrap items-center justify-between gap-3">
    <nav class="flex flex-wrap gap-2" aria-label="<?= e($t('admin.choose_page')) ?>">
        <?php foreach ($schemaPages as $key => $page): ?>
            <a class="<?= $key === $schemaPageKey ? 'admin-btn-primary' : 'admin-btn-ghost' ?>"
                <?= $key === $schemaPageKey ? 'aria-current="page"' : '' ?>
                href="<?= e(APP_URL . '/admin/schema-page/' . $key . $langQuery) ?>"><?= e($page['label']) ?></a>
        <?php endforeach; ?>
    </nav>

    <div class="flex flex-wrap items-center gap-2">
        <div class="inline-flex items-center gap-1 p-1 rounded-lg bg-white border border-border" aria-label="<?= e($t('translation.language')) ?>">
            <?php foreach ($schemaLanguages as $langObj): ?>
                <?php $code = $langObj->code; ?>
                <?php $url = APP_URL . '/admin/schema-page/' . $schemaPageKey . ($code === RequestLanguage::DEFAULT ? '' : '?lang=' . rawurlencode($code)); ?>
                <a href="<?= e($url) ?>"
                    class="px-3 py-1 rounded text-xs font-semibold no-underline transition <?= $code === $schemaLanguage ? 'bg-secondary text-white' : 'text-dark hover:bg-surface' ?>">
                    <?= e(strtoupper($code)) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/admin/contents/edit/' . $schemaContentKey . $langQuery) ?>">
            <?= e($t('admin.edit_schema_data')) ?>
        </a>
    </div>
</div>
<?php
$schemaAction = APP_URL . '/admin/schema-page/' . $schemaPageKey . $langQuery;
$metadataAction = APP_URL . '/admin/schema-page/' . $schemaPageKey . '/metadata' . $langQuery;
require VIEWS_PATH . '/admin/_components/seo.php';
