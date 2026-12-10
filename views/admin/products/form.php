<?php
/** @var Product|null $product */
/** @var Category[] $categoryTree */
$isEdit = $product !== null;
$action = $isEdit ? APP_URL . '/admin/products/update/' . (int) $product->id : APP_URL . '/admin/products/store';
?>
<?php if ($isEdit): ?>
    <div class="mb-3">
        <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $product->id) ?>" class="admin-btn-ghost">Đánh giá sản phẩm</a>
    </div>
<?php endif; ?>
<div class="max-w-3xl admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4"
        data-slug-check="<?= e(APP_URL . '/admin/products/check-slug') ?>"
        data-slug-source="name"
        data-slug-entity-id="<?= e($product?->id ?? '') ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label">Tên sản phẩm *</label>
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
                <label for="product-category" class="admin-label">Danh mục</label>
                <select id="product-category" name="category_id" class="admin-input">
                    <option value="">-- Chọn danh mục --</option>
                    <?php
                    $selectedCategoryId = $product?->categoryId;
                    require VIEWS_PATH . '/admin/_components/category_options.php';
                    ?>
                </select>
            </div>

            <div>
                <label class="admin-label">Giá (VNĐ) *</label>
                <input type="number" name="price" min="0" step="1000" required value="<?= e($isEdit ? $product->price : 0) ?>" class="admin-input">
            </div>
        </div>

        <label>
            <span class="admin-label">SKU</span>
            <input type="text" name="sku" maxlength="100" value="<?= e($product?->sku ?? '') ?>" class="admin-input">
        </label>

        <div class="flex items-center gap-6">
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                <input type="checkbox" name="is_hot" value="1" <?= ($isEdit && $product->isHot) ? 'checked' : '' ?>>
                Bán chạy (HOT)
            </label>
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                <input type="checkbox" name="is_new" value="1" <?= ($isEdit && $product->isNew) ? 'checked' : '' ?>>
                Sản phẩm mới (NEW)
            </label>
        </div>

        <div>
            <label class="admin-label">Mô tả</label>
            <textarea name="short_description" rows="3" class="admin-input"><?= e($isEdit ? $product->shortDescription : '') ?></textarea>
            <p class="text-xs text-secondary mt-1">Dùng cho thẻ sản phẩm, danh sách và SEO.</p>
        </div>

        <div>
            <label class="admin-label">Mô tả chi tiết</label>
            <textarea name="description" rows="10" data-rich-text class="admin-input"><?= e($isEdit ? $product->description : '') ?></textarea>
        </div>

        <?php
        $pickerLabel = 'Ảnh đại diện';
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $product->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <div>
            <label class="admin-label">Thư viện ảnh (chọn nhiều ảnh mới hoặc mỗi dòng 1 URL)</label>
            <input type="file" name="gallery_files[]" accept="<?= e(implode(',', array_unique(UPLOAD_IMAGE_TYPES))) ?>" multiple class="text-sm mb-2">
            <textarea name="gallery_text" rows="3" placeholder="Mỗi dòng 1 đường dẫn ảnh" class="admin-input"><?= e($isEdit ? implode("\n", $product->gallery) : '') ?></textarea>
        </div>

        <?php
        $submitLabel = $isEdit ? 'Cập nhật' : 'Lưu sản phẩm';
        $cancelUrl = APP_URL . '/admin/products';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php if ($isEdit):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/product/' . $product->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/product/' . $product->id . '/metadata';
    $schemaSectionId = 'product-json-ld';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
