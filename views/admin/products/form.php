<?php
/** @var Product|null $product */
/** @var Category[] $categories */
$isEdit = $product !== null;
$action = $isEdit ? APP_URL . '/admin/products/update/' . (int) $product->id : APP_URL . '/admin/products/store';
$jsonLdPreview = $isEdit ? [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $product->name,
    'description' => $product->shortDescription !== '' ? $product->shortDescription : $product->getDescriptionText(),
    'image' => array_values($product->gallery ?: [$product->image]),
    'url' => $product->getUrl(),
    'brand' => ['@type' => 'Brand', 'name' => APP_NAME],
    'category' => $product->categoryName,
    'sku' => $product->slug,
    'offers' => [
        '@type' => 'Offer',
        'priceCurrency' => 'VND',
        'price' => number_format($product->price, 0, '.', ''),
        'availability' => 'https://schema.org/InStock',
        'url' => $product->getUrl(),
    ],
] : null;
?>
<div class="max-w-3xl admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label">Tên sản phẩm *</label>
                <input type="text" name="name" required value="<?= e($isEdit ? $product->name : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label">Slug (bỏ trống sẽ tự tạo)</label>
                <input type="text" name="slug" value="<?= e($isEdit ? $product->slug : '') ?>" class="admin-input">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label">Danh mục</label>
                <select name="category_id" class="admin-input">
                    <option value="">-- Chọn danh mục --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat->id ?>" <?= ($isEdit && $product->categoryId === $cat->id) ? 'selected' : '' ?>>
                            <?= e($cat->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="admin-label">Giá (VNĐ) *</label>
                <input type="number" name="price" min="0" step="1000" required value="<?= e($isEdit ? $product->price : 0) ?>" class="admin-input">
            </div>
        </div>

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

        <?php if ($jsonLdPreview !== null): ?>
            <details class="admin-card p-4">
                <summary class="font-semibold text-dark cursor-pointer">Xem JSON-LD sản phẩm</summary>
                <pre class="mt-3 p-3 bg-surface rounded-lg overflow-x-auto text-xs leading-relaxed" aria-label="JSON-LD preview"><?= e(json_encode($jsonLdPreview, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT)) ?></pre>
            </details>
        <?php endif; ?>

        <?php
        $pickerLabel = 'Ảnh đại diện';
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $product->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <div>
            <label class="admin-label">Thư viện ảnh (chọn nhiều ảnh mới hoặc mỗi dòng 1 URL)</label>
            <input type="file" name="gallery_files[]" accept="image/*" multiple class="text-sm mb-2">
            <textarea name="gallery_text" rows="3" placeholder="Mỗi dòng 1 đường dẫn ảnh" class="admin-input"><?= e($isEdit ? implode("\n", $product->gallery) : '') ?></textarea>
        </div>

        <?php
        $submitLabel = $isEdit ? 'Cập nhật' : 'Lưu sản phẩm';
        $cancelUrl = APP_URL . '/admin/products';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
