<?php
/** @var Product|null $product */
/** @var Category[] $categories */
$isEdit = $product !== null;
$action = $isEdit ? APP_URL . '/admin/products/update/' . (int) $product->id : APP_URL . '/admin/products/store';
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
            <textarea name="description" rows="4" class="admin-input"><?= e($isEdit ? $product->description : '') ?></textarea>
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
