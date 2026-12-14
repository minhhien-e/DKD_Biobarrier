<?php
/** @var Category[]|NewsCategory[] $categoryTree */
/** @var int|null $selectedCategoryId */
$fixedLang = isset($translationEntity) && $translationEntity !== null ? $translationEntity->languageCode : null;
?>
<?php foreach (BaseTreeEntity::walkTree($categoryTree, $excludedCategoryId ?? null) as ['node' => $option, 'depth' => $depth]): ?>
    <?php if ($fixedLang !== null && $option->languageCode !== $fixedLang) continue; ?>
    <option value="<?= (int) $option->id ?>"
        data-option-lang="<?= e($option->languageCode) ?>"
        <?= $selectedCategoryId === $option->id ? 'selected' : '' ?>>
        <?= e(str_repeat('— ', $depth) . $option->name . ' (' . strtoupper($option->languageCode) . ')') ?>
    </option>
<?php endforeach; ?>
