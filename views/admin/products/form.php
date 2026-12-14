<?php

/** @var Product|null $product */
/** @var Category[] $categoryTree */
$isEdit = $product !== null;
$translationBaseUrl = APP_URL . '/admin/products';
$sharedProduct = ($product ?? $translationSource)?->group;
$action = $isEdit ? APP_URL . '/admin/products/update/' . (int) $product->id : APP_URL . '/admin/products/store';
$tagOptions = [
    'hot' => 'admin.bestseller',
    'new' => 'admin.new_product',
    'sale' => 'admin.sale_product',
    'salee' => 'admin.salee_product',
];
?>
<?php if ($isEdit): ?>
        <div class="mb-3">
            <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $product->id) ?>" class="admin-btn-ghost"><?= e($t('product.reviews')) ?></a>
        </div>
<?php endif; ?>
<div class="w-full admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4"
        data-slug-check="<?= e(APP_URL . '/admin/products/check-slug') ?>"
        data-slug-source="name"
        data-slug-entity-id="<?= e($product?->id ?? '') ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <?php require VIEWS_PATH . '/admin/_components/translation_fields.php'; ?>
        <?php if ($sharedProduct !== null): ?>
                <p class="text-xs text-paragraph"><?= e($t('translation.shared_product')) ?></p>
        <?php endif; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label"><?= e($t('admin.product_name_required')) ?></label>
                <input type="text" name="name" required maxlength="255" value="<?= e($isEdit ? $product->name : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label" for="product-slug">Slug</label>
                <input type="text" id="product-slug" name="slug" maxlength="255"
                    value="<?= e($isEdit ? $product->slug : '') ?>" class="admin-input"
                    aria-describedby="product-slug-message">
                <p id="product-slug-message" class="admin-field-error" data-slug-message aria-live="polite" hidden></p>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="product-category" class="admin-label"><?= e($t('admin.category')) ?></label>
                <select id="product-category" name="category_id" class="admin-input">
                    <option value=""><?= e($t('admin.choose_category')) ?></option>
                    <?php

                    $selectedCategoryId = $product?->categoryId;
                    require VIEWS_PATH . '/admin/_components/category_options.php';
                    ?>
                </select>
            </div>

            <div>
                <label class="admin-label"><?= e($t('admin.price_required')) ?></label>
                <input type="number" name="price" min="0" step="1000" required value="<?= e($sharedProduct?->price ?? 0) ?>" class="admin-input"
                    <?= $translationSource === null ? '' : 'readonly' ?>>
            </div>
        </div>

        <label>
            <span class="admin-label">SKU</span>
            <input type="text" name="sku" maxlength="100" value="<?= e($sharedProduct?->sku ?? '') ?>" class="admin-input"
                <?= $translationSource === null ? '' : 'readonly' ?>>
        </label>

        <div class="flex flex-wrap items-center gap-6">
            <input type="hidden" name="is_active" value="0">
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                <input type="checkbox" name="is_active" value="1" <?= ($sharedProduct?->isActive ?? true) ? 'checked' : '' ?>>
                Hiển thị nhóm sản phẩm trên website
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            <?php foreach ($tagOptions as $code => $label): ?>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                        <input type="checkbox" name="tags[]" value="<?= e($code) ?>" <?= in_array($code, $product?->badges ?? [], true) ? 'checked' : '' ?>>
                        <?= e($t($label)) ?>
                    </label>
            <?php endforeach; ?>
        </div>

        <div>
            <label class="admin-label"><?= e($t('common.description')) ?></label>
            <textarea name="short_description" rows="3" class="admin-input"><?= e($isEdit ? $product->shortDescription : '') ?></textarea>
            <p class="text-xs text-secondary mt-1"><?= e($t('admin.description_hint')) ?></p>
        </div>

        <div>
            <label class="admin-label"><?= e($t('admin.detailed_description')) ?></label>
            <textarea name="description" rows="10" data-rich-text class="admin-input"><?= e($isEdit ? $product->description : '') ?></textarea>
        </div>

        <?php

        $pickerLabel = $t('admin.cover_image');
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $product->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <div>
            <label class="admin-label"><?= e($t('admin.gallery')) ?></label>
            <input type="file" name="gallery_files[]" accept="<?= e(implode(',', array_unique(UPLOAD_IMAGE_TYPES))) ?>" multiple class="text-sm mb-2">
            <textarea name="gallery_text" rows="3" placeholder="<?= e($t('admin.gallery_placeholder')) ?>" class="admin-input"><?= e($isEdit ? implode("\n", $product->gallery) : '') ?></textarea>
        </div>

        <?php

        $submitLabel = $isEdit ? $t('admin.update') : $t('admin.save_product');
        $cancelUrl = APP_URL . '/admin/products';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php

if ($isEdit):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/product/' . $product->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/product/' . $product->id . '/metadata';
    $schemaSectionId = 'product-json-ld';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
