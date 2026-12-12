<?php
$jsonLdValue = $schemaEntry?->jsonLd ?? '';
$jsonLdIsActive = $schemaEntry?->isActive;
$jsonLdDraft = $seoSchemaDraft;
$jsonLdSubmitLabel = $t('admin.seo_save_json');
$meta = $metadataEntry ?? null;
$metaAction = $metadataAction ?? ($schemaAction . '/metadata');
$schemaAnchor = $schemaSectionId ?? 'entity-json-ld';
$overviewUrl = APP_URL . SeoAdminQuery::PATH . ($seoContext === '' ? '' : '?' . $seoContext);
$checkUrl = APP_URL . SeoAdminQuery::PATH . '/check?' . http_build_query([
    'type' => $seoTarget->type->value, 'key' => $seoTarget->key, 'seo_context' => $seoContext,
]);

$fieldGroups = [
    'general' => [
        'title' => [$t('admin.seo_title'), 'title', 'pageTitle', 255, false],
        'description' => [$t('admin.seo_description'), 'description', 'metaDescription', 320, true],
    ],
    'open-graph' => [
        'og_title' => [$t('admin.seo_og_title'), 'ogTitle', 'ogTitle', 255, false],
        'og_description' => [$t('admin.seo_og_description'), 'ogDescription', 'ogDescription', 320, true],
        'og_image' => [$t('admin.seo_og_image'), 'ogImage', 'ogImage', 500, false],
    ],
    'advanced' => [
        'canonical_url' => [$t('admin.seo_canonical'), 'canonicalUrl', 'canonicalUrl', 500, false],
        'robots' => ['Robots', 'robots', 'metaRobots', 100, false],
    ],
];
$draftActive = $seoMetaDraft['active'] ?? $meta?->isActive ?? true;
$editableMeta = $meta?->isGenerated ? null : $meta;
$baselineJson = json_encode($seoDefaults, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
?>
<section id="<?= e($schemaAnchor) ?>" class="w-full mt-6 admin-card admin-seo-card" data-seo-card>
    <div class="admin-seo-card-header">
        <div>
            <h2>SEO</h2>
            <a href="<?= e($seoTarget->url) ?>" class="admin-seo-url" target="_blank" rel="noopener"><?= e($t('admin_pages.website')) ?></a>
            · <a href="<?= e($checkUrl) ?>" class="admin-seo-url"><?= e($t('admin.seo_check_html')) ?></a>
            · <a href="<?= e($overviewUrl) ?>" class="admin-seo-url"><?= e($t('admin.overview')) ?></a>
        </div>
        <div class="admin-seo-tabs" role="tablist" aria-label="<?= e($t('admin.seo_settings')) ?>">
            <button type="button" role="tab" id="seo-metadata-tab" class="admin-seo-tab is-active" data-seo-tab="metadata" aria-controls="seo-metadata" aria-selected="true">
                Metadata
            </button>
            <button type="button" role="tab" id="<?= e($schemaAnchor . '-tab') ?>" class="admin-seo-tab" data-seo-tab="schema"
                aria-controls="<?= e($schemaAnchor . '-panel') ?>" aria-selected="false" tabindex="-1">
                Schema JSON-LD
            </button>
        </div>
    </div>
    <div id="seo-metadata" data-seo-panel="metadata" role="tabpanel" aria-labelledby="seo-metadata-tab">
        <form method="POST" action="<?= e($metaAction) ?>" data-seo-metadata="<?= e($baselineJson) ?>"
            data-seo-base="<?= e(APP_URL . '/') ?>" <?= $seoMetaDraft === null ? '' : 'data-seo-draft' ?>>
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="seo_context" value="<?= e($seoContext) ?>">

            <div class="admin-schema-header">
                <h2>Metadata</h2>
                <span class="admin-schema-state">
                    <?= ($meta?->isActive ?? true) ? (($meta?->isGenerated ?? true) ? $t('admin.seo_auto') : $t('admin.seo_custom')) : $t('admin.seo_custom_disabled') ?>
                </span>
            </div>
            <div class="admin-schema-body admin-seo-editor">
                <div class="admin-seo-fields">
                    <button type="button" class="admin-btn-ghost"
                        data-seo-suggest="<?= e(json_encode($seoSuggestions, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE)) ?>">
                        <?= e($t('admin.seo_suggest')) ?>
                    </button>
                    <?php foreach ($fieldGroups as $groupKey => $group): ?>
                        <?php if ($groupKey === 'open-graph'): ?>
                            <fieldset class="admin-seo-open-graph" id="seo-open-graph">
                                <legend><?= e($t('admin.seo_open_graph')) ?></legend>
                        <?php elseif ($groupKey === 'advanced'): ?>
                            <details class="admin-seo-advanced" <?= array_intersect_key($seoMetaDraft['errors'] ?? [], $group) ? 'open' : '' ?>>
                                <summary><?= e($t('admin.seo_advanced')) ?></summary>
                        <?php endif; ?>
                        <?php foreach ($group as $field => [$label, $property, $headKey, $limit, $multiline]): ?>
                            <?php
                            $id = 'seo-field-' . $field;
                            $value = $seoMetaDraft['values'][$field] ?? $editableMeta?->$property ?? '';
                            $fieldError = $seoMetaDraft['errors'][$field] ?? null;
                            $effective = $seoEffective[$headKey] ?: ($field === 'robots' ? $t('admin.seo_crawler_default') : $t('admin.seo_no_tag'));
                            ?>
                            <div>
                                <label for="<?= e($id) ?>" class="admin-label"><?= e($label) ?></label>
                                <?php if ($multiline): ?>
                                    <textarea id="<?= e($id) ?>" name="<?= e($field) ?>" maxlength="<?= (int) $limit ?>"
                                        rows="3" class="admin-input" aria-describedby="<?= e($id . '-hint') ?>"
                                        <?= $fieldError === null ? '' : 'aria-invalid="true"' ?>><?= e($value) ?></textarea>
                                <?php else: ?>
                                    <input id="<?= e($id) ?>" name="<?= e($field) ?>" maxlength="<?= (int) $limit ?>"
                                        type="text" value="<?= e($value) ?>" class="admin-input" aria-describedby="<?= e($id . '-hint') ?>"
                                        <?= $fieldError === null ? '' : 'aria-invalid="true"' ?>>
                                <?php endif; ?>
                                <p id="<?= e($id . '-hint') ?>" class="admin-seo-field-hint">
                                    <?php if ($fieldError !== null): ?>
                                        <span class="admin-field-error"><?= e($fieldError) ?></span>
                                    <?php endif; ?>
                                    <span><?= e($t('admin.seo_in_use', ['value' => $effective])) ?></span>
                                </p>
                            </div>
                        <?php endforeach; ?>
                        <?php if ($groupKey === 'open-graph'): ?>
                            </fieldset>
                        <?php elseif ($groupKey === 'advanced'): ?>
                            </details>
                        <?php endif; ?>
                    <?php endforeach; ?>
                    <label class="flex items-center gap-2 text-sm font-semibold text-dark">
                        <input type="checkbox" name="is_active" value="1" <?= $draftActive ? 'checked' : '' ?>>
                        <?= e($t('admin.seo_use_custom')) ?>
                    </label>
                </div>
                <div class="admin-seo-previews">
                    <section class="admin-seo-preview" aria-label="<?= e($t('admin.seo_search_preview')) ?>">
                        <h3><?= e($t('admin.seo_search_preview')) ?></h3>
                        <p class="admin-seo-preview-title" data-seo-preview="pageTitle"><?= e($seoEffective['pageTitle']) ?></p>
                        <p class="admin-seo-url" data-seo-preview="canonicalUrl"><?= e($seoEffective['canonicalUrl']) ?></p>
                        <p data-seo-preview="metaDescription"><?= e($seoEffective['metaDescription']) ?></p>
                    </section>
                    <section class="admin-seo-preview" aria-label="<?= e($t('admin.seo_share_preview')) ?>">
                        <h3><?= e($t('admin.seo_graph_preview')) ?></h3>
                        <?php $shareImage = seo_absolute_url($seoEffective['ogImage']); ?>
                        <img data-seo-preview="ogImage" <?= $shareImage !== null ? 'src="' . e($shareImage) . '"' : 'hidden' ?> alt="" loading="lazy">
                        <p class="admin-seo-preview-title" data-seo-preview="ogTitle"><?= e($seoEffective['ogTitle']) ?></p>
                        <p data-seo-preview="ogDescription"><?= e($seoEffective['ogDescription']) ?></p>
                    </section>
                    <p class="admin-seo-field-hint" data-seo-preview-state aria-live="polite"><?= e($t('admin.seo_show_saved')) ?></p>
                </div>
            </div>
            <footer class="admin-schema-footer justify-end border-t border-border">
                <button type="submit" class="admin-btn-primary"><?= e($t('admin.seo_save_metadata')) ?></button>
            </footer>
        </form>
    </div>
    <div id="<?= e($schemaAnchor . '-panel') ?>" data-seo-panel="schema" role="tabpanel" aria-labelledby="<?= e($schemaAnchor . '-tab') ?>" hidden>
        <form method="POST" action="<?= e($schemaAction) ?>">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="seo_context" value="<?= e($seoContext) ?>">
            <?php require VIEWS_PATH . '/admin/_components/json_ld_editor.php'; ?>
        </form>
    </div>
</section>

<?php unset($metadataAction, $schemaSectionId); ?>
