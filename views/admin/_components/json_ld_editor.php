<?php
/**
 * $jsonLdValue is the current JSON-LD string.
 * $jsonLdFieldName optionally sets the field name for a parent form.
 * $jsonLdDefaults optionally supplies a document generated from the current entity.
 * $jsonLdIsActive reports the status of a saved record, when available.
 * $jsonLdSubmitLabel optionally enables saving through the parent form.
 */
$savedJsonLd = $jsonLdValue ?? '';
$hasSavedJsonLd = trim($savedJsonLd) !== '';
$editorJsonFlags = JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE;
$generatedJsonLd = isset($jsonLdDefaults) && $jsonLdDefaults !== [] ? json_encode($jsonLdDefaults, $editorJsonFlags) : false;
$hasGeneratedJsonLd = $generatedJsonLd !== false;
$savedDocument = $hasSavedJsonLd ? json_decode($savedJsonLd) : null;
$editorJsonLd = $hasSavedJsonLd
    ? ($savedDocument === null ? $savedJsonLd : (json_encode($savedDocument, $editorJsonFlags) ?: $savedJsonLd))
    : ($hasGeneratedJsonLd ? $generatedJsonLd : '');
$hasDraft = isset($jsonLdDraft);
$schemaState = match (true) {
    ($jsonLdIsActive ?? null) === false => $t('admin.seo_off'),
    $hasSavedJsonLd => $t('admin.seo_json_custom'),
    $hasGeneratedJsonLd => $t('admin.seo_auto'),
    default => $t('admin.seo_json_unset'),
};
$schemaDescription = match (true) {
    ($jsonLdIsActive ?? null) === false => $t('admin.seo_json_saved_disabled'),
    $hasSavedJsonLd => $t('admin.seo_json_using_saved'),
    $hasGeneratedJsonLd => $t('admin.seo_json_using_auto'),
    default => $t('admin.seo_json_none'),
};
?>
<section class="admin-card admin-schema-editor" data-json-ld-editor <?= $hasDraft ? 'data-json-ld-draft' : '' ?>>
    <header class="admin-schema-header">
        <div>
            <h2>Schema JSON-LD</h2>
            <p><?= e($schemaDescription) ?></p>
        </div>
        <span class="admin-schema-state" data-json-ld-state <?= $hasDraft ? 'data-draft' : '' ?>>
            <?= e($hasDraft ? $t('admin.seo_json_draft') : $schemaState) ?>
        </span>
    </header>

    <div class="admin-schema-body">
        <textarea name="<?= e($jsonLdFieldName ?? 'json_ld') ?>" rows="9"
            data-json-ld-value class="admin-input admin-schema-input" aria-label="<?= e($t('admin.seo_json_code')) ?>"
            spellcheck="false" autocapitalize="off" autocomplete="off"><?= e($jsonLdDraft ?? $editorJsonLd) ?></textarea>
    </div>
    <p data-json-ld-status role="status" class="admin-schema-feedback" hidden></p>

    <?php if ($hasGeneratedJsonLd): ?>
        <details class="admin-seo-advanced admin-seo-template">
            <summary><?= e($t('admin.seo_json_example')) ?></summary>
            <pre><?= e($generatedJsonLd) ?></pre>
        </details>
    <?php endif; ?>

    <?php if ($hasGeneratedJsonLd || isset($jsonLdSubmitLabel)): ?>
        <footer class="admin-schema-footer">
            <?php if ($hasGeneratedJsonLd): ?>
                <button type="button" data-json-ld-generate="<?= e($generatedJsonLd) ?>"
                    class="admin-btn-ghost"><?= e($t('admin.seo_json_generate')) ?></button>
            <?php endif; ?>
            <?php if (isset($jsonLdSubmitLabel)): ?>
                <button type="submit" data-json-ld-save class="admin-btn-primary" <?= $hasDraft ? '' : 'disabled' ?>><?= e($jsonLdSubmitLabel) ?></button>
                <?php if ($hasSavedJsonLd && $hasGeneratedJsonLd): ?>
                    <button type="submit" name="schema_mode" value="auto" data-json-ld-auto class="admin-btn-ghost">
                        <?= e($t('admin.seo_json_use_auto')) ?>
                    </button>
                <?php endif; ?>
            <?php endif; ?>
        </footer>
    <?php endif; ?>
</section>
