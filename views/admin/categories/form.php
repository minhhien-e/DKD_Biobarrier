<?php
/** @var Category|NewsCategory|null $category */
$isEdit = $category !== null;
$categoryBaseUrl = APP_URL . ($categoryBasePath ?? '/admin/categories');
$action = $isEdit ? $categoryBaseUrl . '/update/' . (int) $category->id : $categoryBaseUrl . '/store';
?>
<div class="max-w-2xl admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4"
        data-slug-check="<?= e($categoryBaseUrl . '/check-slug') ?>" data-slug-source="name"
        data-slug-entity-id="<?= e($category?->id ?? '') ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div>
            <label class="admin-label">Tên danh mục *</label>
            <input type="text" name="name" required maxlength="255" value="<?= e($isEdit ? $category->name : '') ?>" class="admin-input">
        </div>

        <div>
            <label class="admin-label" for="category-slug">Slug (tự tạo nếu trống)</label>
            <input type="text" id="category-slug" name="slug" maxlength="255"
                value="<?= e($category?->slug ?? '') ?>" class="admin-input" aria-describedby="category-slug-message">
            <p id="category-slug-message" class="admin-field-error" data-slug-message aria-live="polite" hidden></p>
        </div>

        <div>
            <label for="category-parent" class="admin-label">Danh mục cha</label>
            <select id="category-parent" name="parent_id" class="admin-input">
                <option value="">Danh mục gốc</option>
                <?php
                $selectedCategoryId = $category?->parentId;
                $excludedCategoryId = $category?->id;
                require VIEWS_PATH . '/admin/_components/category_options.php';
                ?>
            </select>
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
        $cancelUrl = $categoryBaseUrl;
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php if ($isEdit && ($categorySeoEnabled ?? true)):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/category/' . $category->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/category/' . $category->id . '/metadata';
    $schemaCardWidth = 'max-w-2xl';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
