<?php
/** @var Category|null $category */
$isEdit = $category !== null;
$action = $isEdit ? APP_URL . '/admin/categories/update/' . (int) $category->id : APP_URL . '/admin/categories/store';
?>
<div class="max-w-2xl admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div>
            <label class="admin-label">Tên danh mục *</label>
            <input type="text" name="name" required value="<?= e($isEdit ? $category->name : '') ?>" class="admin-input">
        </div>

        <div>
            <label class="admin-label">Slug (bỏ trống sẽ tự tạo)</label>
            <input type="text" name="slug" value="<?= e($isEdit ? $category->slug : '') ?>" class="admin-input">
        </div>

        <div>
            <label class="admin-label">Mô tả</label>
            <textarea name="description" rows="4" class="admin-input"><?= e($isEdit ? $category->description : '') ?></textarea>
        </div>

        <?php
        $pickerLabel = 'Ảnh danh mục';
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $category->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php
        $submitLabel = $isEdit ? 'Cập nhật' : 'Lưu danh mục';
        $cancelUrl = APP_URL . '/admin/categories';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php if ($isEdit):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/category/' . $category->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/category/' . $category->id . '/metadata';
    $schemaCardWidth = 'max-w-2xl';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
