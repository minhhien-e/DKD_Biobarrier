<?php if ($translationEntity !== null): ?>
    <?php
    $missingByCode = [];
    foreach ($translationLanguages as $option) {
        $missingByCode[$option->code] = $option;
    }
    $allCodes = array_values(array_unique(array_merge(
        array_keys($existingTranslations),
        array_keys($missingByCode)
    )));
    usort($allCodes, static function (string $a, string $b): int {
        if ($a === RequestLanguage::DEFAULT) return -1;
        if ($b === RequestLanguage::DEFAULT) return 1;
        return strcmp($a, $b);
    });
    ?>
    <div class="flex flex-wrap items-center gap-2">
        <span class="text-sm font-semibold text-dark mr-1"><?= e($t('translation.language')) ?>:</span>
        <?php foreach ($allCodes as $code): ?>
            <?php if ($code === $translationEntity->languageCode): ?>
                <span class="admin-btn-primary text-xs px-3 py-1.5 cursor-default">
                    <?= e(strtoupper($code)) ?>
                </span>
            <?php elseif (isset($existingTranslations[$code])): ?>
                <a class="admin-btn-ghost text-xs px-3 py-1.5 no-underline"
                    href="<?= e($translationBaseUrl . '/edit/' . $existingTranslations[$code]->id) ?>">
                    <?= e(strtoupper($code)) ?>
                </a>
            <?php elseif (isset($missingByCode[$code])): ?>
                <a class="admin-btn-ghost text-xs px-3 py-1.5 no-underline border-dashed text-paragraph hover:text-secondary"
                    href="<?= e($translationBaseUrl . '/create?translation_of=' . $translationEntity->id . '&lang=' . urlencode($code)) ?>"
                    title="<?= e($t('translation.add') . ': ' . $missingByCode[$code]->name) ?>">
                    + <?= e(strtoupper($code)) ?>
                </a>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <?php
    $requestedLang = strtolower(trim((string) ($_GET['lang'] ?? '')));
    $selectedLang = RequestLanguage::DEFAULT;
    foreach ($translationLanguages as $option) {
        if ($option->code === $requestedLang) {
            $selectedLang = $option->code;
            break;
        }
    }
    ?>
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
                <option value="<?= e($option->code) ?>" <?= $option->code === $selectedLang ? 'selected' : '' ?>>
                    <?= e($option->name) ?>
                </option>
            <?php endforeach; ?>
        </select>
    </label>
<?php endif; ?>
