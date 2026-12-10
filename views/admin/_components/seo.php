<?php
/**
 * Unified SEO Card: Metadata (SEO) + Schema JSON-LD
 * @var string $schemaAction
 * @var string|null $metadataAction
 * @var SeoSchema|null $schemaEntry
 * @var SeoMeta|null $metadataEntry
 * @var array|null $jsonLdDefaults
 */
$jsonLdValue = $schemaEntry?->jsonLd ?? '';
$jsonLdIsActive = $schemaEntry?->isActive;
$jsonLdSubmitLabel = 'Lưu JSON-LD';
$meta = $metadataEntry ?? null;
$metaAction = $metadataAction ?? ($schemaAction . '/metadata');
$schemaAnchor = $schemaSectionId ?? 'entity-json-ld';
?>
<section id="<?= e($schemaAnchor) ?>" class="<?= e($schemaCardWidth ?? 'max-w-3xl') ?> mt-6 admin-card admin-seo-card" data-seo-card>
    <div class="admin-seo-card-header">
        <div>
            <h2>SEO</h2>
        </div>
        <div class="admin-seo-tabs" role="tablist" aria-label="Cấu hình SEO">
            <button type="button" role="tab" class="admin-seo-tab is-active" data-seo-tab="metadata" aria-selected="true">
                Metadata
            </button>
            <button type="button" role="tab" class="admin-seo-tab" data-seo-tab="schema" aria-selected="false">
                Schema JSON-LD
            </button>
        </div>
    </div>

    <!-- Tab 1: SEO Metadata -->
    <div id="seo-metadata" data-seo-panel="metadata">
        <form method="POST" action="<?= e($metaAction) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

            <div class="admin-schema-header">
                <div>
                    <h2>SEO Metadata</h2>
                    <p>Tùy chỉnh thẻ tiêu đề, mô tả tìm kiếm, Canonical và Open Graph chia sẻ mạng xã hội.</p>
                </div>
                <span class="admin-schema-state">
                    <?= $meta === null ? 'Mặc định' : ($meta->isActive ? 'Đang bật' : 'Đang tắt') ?>
                </span>
            </div>

            <div class="admin-schema-body flex flex-col gap-4">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="admin-label">Tiêu đề SEO (Title)</label>
                        <input type="text" name="title" maxlength="255"
                            value="<?= e($meta?->title ?? '') ?>"
                            placeholder="Để trống để dùng tiêu đề mặc định"
                            class="admin-input">
                    </div>

                    <div>
                        <label class="admin-label">Robots</label>
                        <input type="text" name="robots" maxlength="100"
                            value="<?= e($meta?->robots ?? 'index,follow') ?>"
                            placeholder="index,follow"
                            class="admin-input">
                    </div>
                </div>

                <div>
                    <label class="admin-label">Mô tả SEO (Meta Description)</label>
                    <textarea name="description" rows="3" maxlength="320"
                        placeholder="Mô tả ngắn hiển thị trên kết quả tìm kiếm Google (tối đa 320 ký tự)"
                        class="admin-input"><?= e($meta?->description ?? '') ?></textarea>
                </div>

                <div>
                    <label class="admin-label">URL chuẩn (Canonical URL)</label>
                    <input type="text" name="canonical_url" maxlength="500"
                        value="<?= e($meta?->canonicalUrl ?? '') ?>"
                        placeholder="Để trống để tự dùng URL hiện tại của trang"
                        class="admin-input">
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="admin-label">Open Graph Title (og:title)</label>
                        <input type="text" name="og_title" maxlength="255"
                            value="<?= e($meta?->ogTitle ?? '') ?>"
                            placeholder="Để trống sẽ dùng Tiêu đề SEO"
                            class="admin-input">
                    </div>

                    <div>
                        <label class="admin-label">Ảnh chia sẻ (og:image)</label>
                        <input type="text" name="og_image" maxlength="500"
                            value="<?= e($meta?->ogImage ?? '') ?>"
                            placeholder="URL ảnh chia sẻ Facebook / Zalo"
                            class="admin-input">
                    </div>
                </div>

                <div>
                    <label class="admin-label">Open Graph Description (og:description)</label>
                    <textarea name="og_description" rows="2" maxlength="320"
                        placeholder="Để trống sẽ dùng Mô tả SEO"
                        class="admin-input"><?= e($meta?->ogDescription ?? '') ?></textarea>
                </div>

                <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                    <input type="checkbox" name="is_active" value="1" <?= ($meta === null || $meta->isActive) ? 'checked' : '' ?>>
                    Kích hoạt Metadata này trên website
                </label>
            </div>

            <footer class="admin-schema-footer justify-end border-t border-border">
                <button type="submit" class="admin-btn-primary">Lưu Metadata</button>
            </footer>
        </form>
    </div>

    <!-- Tab 2: Schema JSON-LD -->
    <div data-seo-panel="schema" hidden>
        <form method="POST" action="<?= e($schemaAction) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <?php require VIEWS_PATH . '/admin/_components/json_ld_editor.php'; ?>
        </form>
    </div>
</section>

<script>
(() => {
    const card = document.currentScript.previousElementSibling;
    const tabs = Array.from(card.querySelectorAll('[data-seo-tab]'));
    const panels = Array.from(card.querySelectorAll('[data-seo-panel]'));

    const activate = (name) => {
        tabs.forEach((tab) => {
            const active = tab.dataset.seoTab === name;
            tab.classList.toggle('is-active', active);
            tab.setAttribute('aria-selected', String(active));
        });
        panels.forEach((panel) => {
            panel.hidden = panel.dataset.seoPanel !== name;
        });
    };

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => activate(tab.dataset.seoTab));
    });

    if (window.location.hash === '#seo-metadata') {
        activate('metadata');
    } else if (window.location.hash === '#<?= e($schemaAnchor) ?>') {
        activate('schema');
    }
})();
</script>
<?php unset($metadataAction, $schemaSectionId, $schemaCardWidth); ?>
