<?php if ($translationEntity !== null): ?>
    <div class="flex flex-wrap items-center gap-3">
        <span><?= e($t('translation.language')) ?>: <?= e(strtoupper($translationEntity->languageCode)) ?></span>
        <?php foreach ($existingTranslations as $code => $variant): ?>
            <?php if ($variant->id !== $translationEntity->id): ?>
                <a class="admin-btn-ghost" href="<?= e($translationBaseUrl . '/edit/' . $variant->id) ?>"><?= e(strtoupper($code)) ?></a>
            <?php endif; ?>
        <?php endforeach; ?>
        <?php if ($translationLanguages !== []): ?>
            <a class="admin-btn-ghost" href="<?= e($translationBaseUrl . '/create?translation_of=' . $translationEntity->id) ?>">
                <?= e($t('translation.add')) ?>
            </a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <?php if ($translationSource !== null): ?>
        <input type="hidden" name="translation_of" value="<?= e($translationSource->id) ?>">
    <?php endif; ?>
    <label>
        <span class="admin-label"><?= e($t('translation.language')) ?></span>
        <select name="language_code" required class="admin-input">
            <?php if ($translationLanguages === []): ?>
                <option value=""><?= e($t('translation.none_available')) ?></option>
            <?php endif; ?>
            <?php foreach ($translationLanguages as $option): ?>
                <option value="<?= e($option->code) ?>" <?= $option->code === RequestLanguage::DEFAULT ? 'selected' : '' ?>>
                    <?= e($option->name) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
<?php endif; ?>
