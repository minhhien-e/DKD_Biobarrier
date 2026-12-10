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
$schemaState = match (true) {
    ($jsonLdIsActive ?? null) === false => 'Đang tắt',
    $hasSavedJsonLd => 'Bản tùy chỉnh',
    $hasGeneratedJsonLd => 'Tự động',
    default => 'Chưa thiết lập',
};
$schemaDescription = match (true) {
    ($jsonLdIsActive ?? null) === false => 'Bản JSON-LD đã lưu đang tắt trên website.',
    $hasSavedJsonLd => 'Website đang dùng bản JSON-LD đã lưu.',
    $hasGeneratedJsonLd => 'Website tự tạo JSON-LD từ thông tin đã lưu.',
    default => 'Chưa có JSON-LD cho mục này.',
};
?>
<section class="admin-card admin-schema-editor">
    <header class="admin-schema-header">
        <div>
            <h2>Schema JSON-LD</h2>
            <p><?= e($schemaDescription) ?></p>
        </div>
        <span class="admin-schema-state" data-json-ld-state><?= e($schemaState) ?></span>
    </header>

    <div class="admin-schema-body">
        <textarea name="<?= e($jsonLdFieldName ?? 'json_ld') ?>" rows="9"
            data-json-ld-value class="admin-input admin-schema-input" aria-label="Mã JSON-LD"
            spellcheck="false" autocapitalize="off" autocomplete="off"><?= e($editorJsonLd) ?></textarea>
    </div>
    <p data-json-ld-status role="status" class="admin-schema-feedback" hidden></p>

    <?php if ($hasGeneratedJsonLd || isset($jsonLdSubmitLabel)): ?>
        <footer class="admin-schema-footer">
            <?php if ($hasGeneratedJsonLd): ?>
                <button type="button" data-json-ld-generate="<?= e($generatedJsonLd) ?>"
                    class="admin-btn-ghost">Tạo từ dữ liệu đã lưu</button>
            <?php endif; ?>
            <?php if (isset($jsonLdSubmitLabel)): ?>
                <button type="submit" data-json-ld-save class="admin-btn-primary" disabled><?= e($jsonLdSubmitLabel) ?></button>
            <?php endif; ?>
        </footer>
    <?php endif; ?>
</section>
<script>
(() => {
    const component = document.currentScript.previousElementSibling;
    const generator = component.querySelector('[data-json-ld-generate]');
    const editor = component.querySelector('[data-json-ld-value]');
    const status = component.querySelector('[data-json-ld-status]');
    const state = component.querySelector('[data-json-ld-state]');
    const save = component.querySelector('[data-json-ld-save]');
    const initialValue = editor.value;
    const savedState = state.textContent;

    const showStatus = (message, error = false) => {
        status.textContent = message;
        status.toggleAttribute('data-error', error);
        status.hidden = false;
    };

    editor.addEventListener('input', () => {
        const changed = editor.value !== initialValue;
        state.textContent = changed ? 'Chưa lưu' : savedState;
        state.toggleAttribute('data-draft', changed);
        if (save) save.disabled = !changed;
        editor.removeAttribute('aria-invalid');
        status.hidden = true;
    });

    generator?.addEventListener('click', () => {
        const value = generator.dataset.jsonLdGenerate.replace(/\r\n?/g, '\n');
        if (editor.value === value) {
            showStatus('Mẫu tự sinh đã có trong ô JSON-LD.');
            return;
        }
        if (editor.value.trim() && editor.value !== initialValue
            && !window.confirm('Thay nội dung chưa lưu trong ô JSON-LD bằng mẫu tự sinh?')) return;
        editor.value = value;
        editor.dispatchEvent(new Event('input', { bubbles: true }));
        editor.focus();
        editor.setSelectionRange(0, 0);
        editor.scrollTop = 0;
        showStatus(value === initialValue ? 'Đã khôi phục mẫu tự sinh.' : 'Đã điền mẫu tự sinh vào ô JSON-LD.');
    });

    editor.form?.addEventListener('submit', (event) => {
        try {
            const document = JSON.parse(editor.value);
            const nodes = Array.isArray(document) ? document : [document];
            if (!nodes.length || !nodes.every(node => node && typeof node === 'object'
                && !Array.isArray(node) && Object.keys(node).length > 0)) {
                throw new Error();
            }
        } catch {
            event.preventDefault();
            editor.setAttribute('aria-invalid', 'true');
            showStatus('JSON-LD chưa hợp lệ. Kiểm tra cú pháp trước khi lưu.', true);
            editor.focus();
        }
    });
})();
</script>
