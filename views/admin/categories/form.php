<?php
/** @var Category|NewsCategory|null $category */
$isEdit = $category !== null;
$categoryBaseUrl = APP_URL . ($categoryBasePath ?? '/admin/categories');
$translationBaseUrl = $categoryBaseUrl;
$action = $isEdit ? $categoryBaseUrl . '/update/' . (int) $category->id : $categoryBaseUrl . '/store';
?>
<div class="w-full admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4"
        data-slug-check="<?= e($categoryBaseUrl . '/check-slug') ?>" data-slug-source="name"
        data-slug-entity-id="<?= e($category?->id ?? '') ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <?php require VIEWS_PATH . '/admin/_components/translation_fields.php'; ?>

        <div>
            <label class="admin-label"><?= e($t('admin.category_name_required')) ?></label>
            <input type="text" name="name" required maxlength="255" value="<?= e($isEdit ? $category->name : '') ?>" class="admin-input">
        </div>

        <div>
            <label class="admin-label" for="category-slug"><?= e($t('admin.slug_auto')) ?></label>
            <input type="text" id="category-slug" name="slug" maxlength="255"
                value="<?= e($category?->slug ?? '') ?>" class="admin-input" aria-describedby="category-slug-message">
            <p id="category-slug-message" class="admin-field-error" data-slug-message aria-live="polite" hidden></p>
        </div>

        <div>
            <label for="category-parent" class="admin-label"><?= e($t('admin.parent_category')) ?></label>
            <select id="category-parent" name="parent_id" class="admin-input">
                <option value=""><?= e($t('admin.root_category')) ?></option>
                <?php
                $selectedCategoryId = $category?->parentId;
                $excludedCategoryId = $category?->id;
                require VIEWS_PATH . '/admin/_components/category_options.php';
                ?>
            </select>
        </div>

        <div>
            <label class="admin-label"><?= e($t('common.description')) ?></label>
            <textarea name="description" rows="4" class="admin-input"><?= e($isEdit ? $category->description : '') ?></textarea>
        </div>

        <?php
        $pickerLabel = $t('admin.category_image');
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $category->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php
        $submitLabel = $isEdit ? $t('admin.update') : $t('admin.save_category');
        $cancelUrl = $categoryBaseUrl;
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php if ($isEdit && isset($seoTarget)):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/' . $seoTarget->type->value . '/' . $seoTarget->key;
    $metadataAction = $schemaAction . '/metadata';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
