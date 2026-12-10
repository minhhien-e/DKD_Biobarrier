<?php
$overviewUrl = APP_URL . SeoAdminQuery::PATH;
?>
<div class="admin-seo-toolbar">
    <form method="GET" action="<?= e($overviewUrl) ?>" class="admin-search" role="search">
        <input type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Tên nội dung hoặc URL"
            class="admin-input admin-search-input" aria-label="Tên nội dung hoặc URL">
        <select name="type" class="admin-input admin-search-select" aria-label="Loại nội dung" data-admin-auto-filter>
            <option value="">Tất cả loại nội dung</option>
            <?php foreach (SeoInventory::TYPES as $type => $label): ?>
                <option value="<?= e($type) ?>" <?= $type === $filters['type'] ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="issue" class="admin-input admin-search-select" aria-label="Vấn đề SEO" data-admin-auto-filter>
            <option value="">Tất cả trạng thái</option>
            <?php foreach (SeoInventory::ISSUES as $issue => $label): ?>
                <option value="<?= e($issue) ?>" <?= $issue === $filters['issue'] ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="admin-btn-ghost">Tìm</button>
        <?php if ($filters['q'] !== '' || $filters['type'] !== '' || $filters['issue'] !== ''): ?>
            <a href="<?= e($overviewUrl) ?>" class="admin-btn-ghost">Xóa lọc</a>
        <?php endif; ?>
    </form>
    <div class="flex flex-wrap gap-2">
        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/admin/schema-page') ?>">SEO trang cố định</a>
        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/sitemap.xml') ?>" target="_blank" rel="noopener">Sitemap</a>
        <a class="admin-btn-ghost" href="<?= e(APP_URL . '/robots.txt') ?>" target="_blank" rel="noopener">Robots.txt</a>
    </div>
</div>

<p class="mb-3 text-sm text-paragraph"><?= (int) $total ?> URL</p>
<?php if ($rows === []): ?>
    <div class="admin-card p-6">Không tìm thấy URL phù hợp.</div>
<?php else: ?>
    <div class="admin-card overflow-x-auto">
        <table class="admin-table">
            <thead>
                <tr>
                    <th scope="col">Nội dung và URL</th>
                    <th scope="col">Metadata</th>
                    <th scope="col">Schema</th>
                    <th scope="col">Trạng thái kiểm tra</th>
                    <th scope="col">Thao tác</th>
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
                            <div class="text-xs text-paragraph"><?= e(SeoInventory::TYPES[$target->type->value]) ?></div>
                            <div class="font-semibold text-dark"><?= e($target->label) ?></div>
                            <a href="<?= e($target->url) ?>" class="admin-seo-url" target="_blank" rel="noopener"><?= e($target->url) ?></a>
                        </td>
                        <td>
                            <a href="<?= e($editMeta) ?>"><?= e($row['metadataActive'] ? $row['metadataState'] : 'Đang tắt') ?></a>
                            <span class="block text-xs text-paragraph"><?= e($row['head']['metaRobots'] ?: 'Mặc định') ?></span>
                        </td>
                        <td><a href="<?= e($editSchema) ?>"><?= e($row['schemaState']) ?></a></td>
                        <td>
                            <?php if ($row['issues'] === []): ?>
                                <span class="text-paragraph">—</span>
                            <?php else: ?>
                                <ul class="admin-seo-issues">
                                    <?php foreach ($row['issues'] as $issue): ?>
                                        <li><a href="<?= e(in_array($issue, ['schema', 'schema_off'], true) ? $editSchema : $editMeta) ?>"><?= e(SeoInventory::ISSUES[$issue]) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="flex flex-wrap gap-2">
                                <a href="<?= e($editMeta) ?>" class="admin-btn-edit">Sửa SEO</a>
                                <a href="<?= e($overviewUrl . '/check?' . http_build_query($params)) ?>" class="admin-btn-ghost">Kiểm tra</a>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php if ($pages > 1): ?>
    <nav class="admin-seo-pagination" aria-label="Phân trang SEO">
        <?php if ($filters['page'] > 1): ?>
            <a class="admin-btn-ghost" href="<?= e($overviewUrl . '?' . http_build_query(array_replace($filters, ['page' => $filters['page'] - 1]))) ?>">Trang trước</a>
        <?php endif; ?>
        <span>Trang <?= (int) $filters['page'] ?> / <?= (int) $pages ?></span>
        <?php if ($filters['page'] < $pages): ?>
            <a class="admin-btn-ghost" href="<?= e($overviewUrl . '?' . http_build_query(array_replace($filters, ['page' => $filters['page'] + 1]))) ?>">Trang sau</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
