<?php
$overviewUrl = APP_URL . SeoAdminQuery::PATH;
?>
<div class="admin-seo-toolbar">
    <form method="GET" action="<?= e($overviewUrl) ?>" class="admin-search" role="search">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="<?= e($t('admin.seo_content_or_url')) ?>"
            class="admin-input admin-search-input" aria-label="<?= e($t('admin.seo_content_or_url')) ?>">
        <select name="type" class="admin-input admin-search-select" aria-label="<?= e($t('admin.seo_content_type')) ?>" data-admin-auto-filter>
            <option value=""><?= e($t('admin.seo_all_content')) ?></option>
            <?php foreach (SeoAuditService::TYPES as $type => $label): ?>
                <option value="<?= e($type) ?>" <?= $type === $filters['type'] ? 'selected' : '' ?>><?= e($t($label)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="issue" class="admin-input admin-search-select" aria-label="<?= e($t('admin.seo_issue')) ?>" data-admin-auto-filter>
            <option value=""><?= e($t('admin.seo_all_status')) ?></option>
            <?php foreach (SeoAuditService::ISSUES as $issue => $label): ?>
                <option value="<?= e($issue) ?>" <?= $issue === $filters['issue'] ? 'selected' : '' ?>><?= e($t($label)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="admin-btn-ghost"><?= e($t('admin.search')) ?></button>
        <?php if ($filters['q'] !== '' || $filters['type'] !== '' || $filters['issue'] !== ''): ?>
            <a href="<?= e($overviewUrl) ?>" class="admin-btn-ghost"><?= e($t('admin.clear_filter')) ?></a>
        <?php endif; ?>
    </form>
    <div class="flex flex-wrap gap-2">
        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/admin/schema-page') ?>"><?= e($t('admin.page_seo')) ?></a>
        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/sitemap.xml') ?>" target="_blank" rel="noopener">Sitemap</a>
        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/robots.txt') ?>" target="_blank" rel="noopener">Robots.txt</a>
    </div>
</div>

<p class="mb-3 text-sm text-paragraph"><?= (int) $total ?> URL</p>
<?php if ($rows === []): ?>
    <div class="admin-card p-6"><?= e($t('admin.seo_no_url')) ?></div>
<?php else: ?>
    <div class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col"><?= e($t('admin.seo_content_url')) ?></th>
                    <th scope="col">Metadata</th>
                    <th scope="col">Schema</th>
                    <th scope="col"><?= e($t('admin.seo_check_status')) ?></th>
                    <th scope="col"><?= e($t('admin.actions')) ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $target = $row['target'];
                    $params = ['type' => $target->type->value, 'key' => $target->key, 'seo_context' => $seoContext];
                    $editMeta = APP_URL . SeoAdminQuery::editorPath($target->editPath, $seoContext, 'seo-metadata');
                    $editSchema = APP_URL . SeoAdminQuery::editorPath($target->editPath, $seoContext, $target->schemaAnchor());
                    ?>
                    <tr>
                        <td>
                            <div class="text-xs text-paragraph"><?= e($t(SeoAuditService::TYPES[$target->type->value])) ?></div>
                            <div class="font-semibold text-dark"><?= e($target->label) ?></div>
                            <a href="<?= e($target->url) ?>" class="admin-seo-url" target="_blank" rel="noopener"><?= e($target->url) ?></a>
                        </td>
                        <td>
                            <a href="<?= e($editMeta) ?>"><?= e($row['metadataActive'] ? $row['metadataState'] : $t('admin.seo_off')) ?></a>
                            <span class="block text-xs text-paragraph"><?= e($row['head']['metaRobots'] ?: $t('admin.seo_default')) ?></span>
                        </td>
                        <td><a href="<?= e($editSchema) ?>"><?= e($row['schemaState']) ?></a></td>
                        <td>
                            <?php if ($row['issues'] === []): ?>
                                <span class="text-paragraph">—</span>
                            <?php else: ?>
                                <ul class="admin-seo-issues">
                                    <?php foreach ($row['issues'] as $issue): ?>
                                        <li><a href="<?= e(in_array($issue, ['schema', 'schema_off'], true) ? $editSchema : $editMeta) ?>"><?= e($t(SeoAuditService::ISSUES[$issue])) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="<?= e($editMeta) ?>" class="admin-btn-edit"><?= e($t('admin.seo_edit')) ?></a>
                                <a href="<?= e($overviewUrl . '/check?' . http_build_query($params)) ?>" class="admin-btn-ghost"><?= e($t('admin.seo_check')) ?></a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if ($pages > 1): ?>
    <nav class="admin-seo-pagination" aria-label="<?= e($t('admin.seo_pagination')) ?>">
        <?php if ($filters['page'] > 1): ?>
            <a class="admin-btn-ghost" href="<?= e($overviewUrl . '?' . http_build_query(array_replace($filters, ['page' => $filters['page'] - 1]))) ?>"><?= e($t('admin.seo_previous')) ?></a>
        <?php endif; ?>
        <span><?= e($t('admin.seo_page', ['page' => (int) $filters['page'], 'pages' => (int) $pages])) ?></span>
        <?php if ($filters['page'] < $pages): ?>
            <a class="admin-btn-ghost" href="<?= e($overviewUrl . '?' . http_build_query(array_replace($filters, ['page' => $filters['page'] + 1]))) ?>"><?= e($t('admin.seo_next')) ?></a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
