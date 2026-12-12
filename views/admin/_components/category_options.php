<?php
/** @var Category[]|NewsCategory[] $categoryTree */
/** @var int|null $selectedCategoryId */
?>
<?php foreach (BaseTreeEntity::walkTree($categoryTree, $excludedCategoryId ?? null) as ['node' => $option, 'depth' => $depth]): ?>
    <option value="<?= (int) $option->id ?>" <?= $selectedCategoryId === $option->id ? 'selected' : '' ?>>
        <?= e(str_repeat('— ', $depth) . $option->name . ' (' . strtoupper($option->languageCode) . ')') ?>
    </option>
<?php endforeach; ?>
