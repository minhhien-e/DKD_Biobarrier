<?php
$overviewUrl = APP_URL . SeoAdminQuery::PATH . ($seoContext === '' ? '' : '?' . $seoContext);
$editUrl = APP_URL . SeoAdminQuery::editorPath($target->editPath, $seoContext, 'seo-metadata');
$rows = [
    'HTTP' => (string) $result['status'],
    'Tiêu đề' => $result['title'],
    'Mô tả' => $result['description'],
    'Canonical' => $result['canonical'],
    'Robots' => $result['robots'],
    'Tiêu đề chia sẻ' => $result['ogTitle'],
    'Mô tả chia sẻ' => $result['ogDescription'],
    'Ảnh chia sẻ' => $result['ogImage'],
];
?>
<div class="admin-seo-toolbar">
    <a href="<?= e($overviewUrl) ?>" class="admin-btn-ghost">Về Tổng quan</a>
    <div class="flex flex-wrap gap-2">
        <a href="<?= e($editUrl) ?>" class="admin-btn-primary">Sửa SEO</a>
        <a href="<?= e($target->url) ?>" target="_blank" rel="noopener" class="admin-btn-ghost">Xem website</a>
        <button type="button" class="admin-btn-ghost" data-seo-copy-url="seo-checked-url" hidden>Sao chép URL</button>
        <a href="https://search.google.com/test/rich-results?url=<?= e(rawurlencode($target->url)) ?>"
            target="_blank" rel="noopener" class="admin-btn-ghost">Rich Results Test</a>
        <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="admin-btn-ghost">Search Console</a>
    </div>
</div>
<div class="admin-card p-6">
    <h2 class="text-xl font-bold text-dark"><?= e($target->label) ?></h2>
    <p id="seo-checked-url" class="admin-seo-url"><?= e($target->url) ?></p>
    <p id="seo-copy-status" class="text-sm text-paragraph" role="status"></p>
    <p class="mb-4 text-sm text-paragraph">HTML của ứng dụng lúc <?= e($result['checkedAt']) ?></p>
    <?php if ($result['categoryCollision']): ?>
        <p class="admin-field-error mb-4">URL này đang mở một danh mục sản phẩm có cùng slug.</p>
    <?php endif; ?>
    <dl class="admin-seo-values">
        <?php foreach ($rows as $label => $value): ?>
            <dt><?= e($label) ?></dt>
            <dd><?= e($value !== '' ? $value : 'Không xuất thẻ') ?></dd>
        <?php endforeach; ?>
        <dt>JSON-LD</dt>
        <dd>
            <?php if ($result['schema'] === []): ?>
                Không xuất JSON-LD
            <?php else: ?>
                <ul>
                    <?php foreach ($result['schema'] as $entry): ?>
                        <li><?= e($entry['valid'] ? (implode(', ', $entry['types']) ?: 'JSON hợp lệ, không tìm thấy loại') : 'JSON-LD lỗi cú pháp') ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </dd>
    </dl>
</div>
