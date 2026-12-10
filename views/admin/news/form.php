<?php
/** @var News|null $news */
$isEdit = $news !== null;
$action = $isEdit ? APP_URL . '/admin/news/update/' . (int) $news->id : APP_URL . '/admin/news/store';
?>
<div class="max-w-3xl admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div>
            <label class="admin-label">Tiêu đề bài viết *</label>
            <input type="text" name="title" required value="<?= e($isEdit ? $news->title : '') ?>" class="admin-input">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="admin-label">Slug (tự tạo nếu trống)</label>
                <input type="text" name="slug" value="<?= e($isEdit ? $news->slug : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label">Ngày đăng</label>
                <input type="text" name="published_at" placeholder="VD: 22 tháng 11, 2025" value="<?= e($isEdit ? $news->publishedAt : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label">Địa điểm</label>
                <input type="text" name="location" placeholder="VD: TP Hồ Chí Minh" value="<?= e($isEdit ? $news->location : '') ?>" class="admin-input">
            </div>
        </div>

        <div>
            <label class="admin-label">Mô tả ngắn</label>
                <textarea name="description" rows="3" class="admin-input"><?= e($isEdit ? $news->description : '') ?></textarea>
        </div>

        <div>
            <label class="admin-label">Nội dung chi tiết</label>
            <textarea name="content" rows="6" data-rich-text class="admin-input"><?= e($isEdit ? $news->content : '') ?></textarea>
        </div>

        <?php
        $pickerLabel = 'Ảnh đại diện';
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $isEdit ? $news->image : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php
        $submitLabel = $isEdit ? 'Cập nhật' : 'Lưu bài viết';
        $cancelUrl = APP_URL . '/admin/news';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php if ($isEdit):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/news/' . $news->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/news/' . $news->id . '/metadata';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
