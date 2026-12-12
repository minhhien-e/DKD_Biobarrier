<?php
$overviewUrl = APP_URL . SeoAdminQuery::PATH . ($seoContext === '' ? '' : '?' . $seoContext);
$editUrl = APP_URL . SeoAdminQuery::editorPath($target->editPath, $seoContext, 'seo-metadata');
$rows = [
    'HTTP' => (string) $result['status'],
    $t('admin.title') => $result['title'],
    $t('common.description') => $result['description'],
    'Canonical' => $result['canonical'],
    'Robots' => $result['robots'],
    $t('admin.seo_share_title') => $result['ogTitle'],
    $t('admin.seo_share_description') => $result['ogDescription'],
    $t('admin.seo_share_image') => $result['ogImage'],
];
?>
<div class="admin-seo-toolbar">
    <a href="<?= e($overviewUrl) ?>" class="admin-btn-ghost"><?= e($t('admin.overview')) ?></a>
    <div class="flex flex-wrap gap-2">
        <a href="<?= e($editUrl) ?>" class="admin-btn-primary"><?= e($t('admin.seo_edit')) ?></a>
        <a href="<?= e($target->url) ?>" target="_blank" rel="noopener" class="admin-btn-ghost"><?= e($t('admin_pages.website')) ?></a>
        <button type="button" class="admin-btn-ghost" data-seo-copy-url="seo-checked-url" hidden><?= e($t('admin.seo_copy_url')) ?></button>
        <a href="https://search.google.com/test/rich-results?url=<?= e(rawurlencode($target->url)) ?>"
            target="_blank" rel="noopener" class="admin-btn-ghost">Rich Results Test</a>
        <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="admin-btn-ghost">Search Console</a>
    </div>
</div>
<div class="admin-card p-6">
    <h2 class="text-xl font-bold text-dark"><?= e($target->label) ?></h2>
    <p id="seo-checked-url" class="admin-seo-url"><?= e($target->url) ?></p>
    <p id="seo-copy-status" class="text-sm text-paragraph" role="status"></p>
    <p class="mb-4 text-sm text-paragraph"><?= e($t('admin.seo_checked_at', ['time' => $result['checkedAt']])) ?></p>
    <?php if ($result['categoryCollision']): ?>
        <p class="admin-field-error mb-4"><?= e($t('admin.seo_slug_collision')) ?></p>
    <?php endif; ?>
    <dl class="admin-seo-values">
        <?php foreach ($rows as $label => $value): ?>
            <dt><?= e($label) ?></dt>
            <dd><?= e($value !== '' ? $value : $t('admin.seo_no_tag')) ?></dd>
        <?php endforeach; ?>
        <dt>JSON-LD</dt>
        <dd>
            <?php if ($result['schema'] === []): ?>
                <?= e($t('admin.seo_no_json')) ?>
            <?php else: ?>
                <ul>
                    <?php foreach ($result['schema'] as $entry): ?>
                        <li><?= e($entry['valid'] ? (implode(', ', $entry['types']) ?: $t('admin.seo_unknown_json_type')) : $t('admin.seo_invalid_json')) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </dd>
    </dl>
</div>
