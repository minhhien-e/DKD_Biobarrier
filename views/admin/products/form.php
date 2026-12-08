<?php
/** @var Product|null $product */
/** @var Category[] $categories */
$isEdit = $product !== null;
$action = $isEdit ? APP_URL . '/admin/products/update/' . (int) $product->id : APP_URL . '/admin/products/store';
?>
<div class="max-w-3xl bg-white rounded-xl border border-border p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Tên sản phẩm *</label>
                <input type="text" name="name" required value="<?= e($isEdit ? $product->name : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Slug (bỏ trống sẽ tự tạo)</label>
                <input type="text" name="slug" value="<?= e($isEdit ? $product->slug : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Danh mục</label>
                <select name="category_id" class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary bg-white">
                    <option value="">-- Chọn danh mục --</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?= (int) $cat->id ?>" <?= ($isEdit && $product->categoryId === $cat->id) ? 'selected' : '' ?>>
                            <?= e($cat->name) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Giá (VNĐ) *</label>
                <input type="number" name="price" min="0" step="1000" required value="<?= e($isEdit ? $product->price : 0) ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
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
            <label class="block text-sm font-semibold text-dark mb-1.5">Mô tả</label>
            <textarea name="description" rows="4"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($isEdit ? $product->description : '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Ảnh đại diện</label>
            <input type="file" name="image_file" accept="image/*" class="text-sm">
            <input type="text" name="image" value="<?= e($isEdit ? $product->image : '') ?>" placeholder="Hoặc nhập đường dẫn ảnh"
                class="mt-2 w-full px-4 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Thư viện ảnh (chọn nhiều ảnh mới hoặc mỗi dòng 1 URL)</label>
            <input type="file" name="gallery_files[]" accept="image/*" multiple class="text-sm">
            <textarea name="gallery_text" rows="3" placeholder="Mỗi dòng 1 đường dẫn ảnh"
                class="mt-2 w-full px-4 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($isEdit ? implode("\n", $product->gallery) : '') ?></textarea>
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-secondary text-white text-sm font-bold border-0 cursor-pointer">
                <?= $isEdit ? 'Cập nhật' : 'Lưu sản phẩm' ?>
            </button>
            <a href="<?= APP_URL ?>/admin/products" class="px-5 py-2.5 rounded-lg bg-surface text-dark text-sm font-semibold no-underline">Hủy</a>
        </div>
    </form>
</div>
