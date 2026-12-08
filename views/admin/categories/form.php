<?php
/** @var Category|null $category */
$isEdit = $category !== null;
$action = $isEdit ? APP_URL . '/admin/categories/update/' . (int) $category->id : APP_URL . '/admin/categories/store';
?>
<div class="max-w-2xl bg-white rounded-xl border border-border p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Tên danh mục *</label>
            <input type="text" name="name" required value="<?= e($isEdit ? $category->name : '') ?>"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Slug (bỏ trống sẽ tự tạo)</label>
            <input type="text" name="slug" value="<?= e($isEdit ? $category->slug : '') ?>"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Mô tả</label>
            <textarea name="description" rows="4"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($isEdit ? $category->description : '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Tải ảnh mới</label>
            <input type="file" name="image_file" accept="image/*" class="text-sm">
            <input type="text" name="image" value="<?= e($isEdit ? $category->image : '') ?>" placeholder="Hoặc nhập đường dẫn ảnh (assets/images/...)"
                class="mt-2 w-full px-4 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-secondary text-white text-sm font-bold border-0 cursor-pointer">
                <?= $isEdit ? 'Cập nhật' : 'Lưu danh mục' ?>
            </button>
            <a href="<?= APP_URL ?>/admin/categories" class="px-5 py-2.5 rounded-lg bg-surface text-dark text-sm font-semibold no-underline">Hủy</a>
        </div>
    </form>
</div>
