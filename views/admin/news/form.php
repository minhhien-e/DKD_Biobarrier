<?php
/** @var News|null $news */
$isEdit = $news !== null;
$action = $isEdit ? APP_URL . '/admin/news/update/' . (int) $news->id : APP_URL . '/admin/news/store';
?>
<div class="max-w-3xl bg-white rounded-xl border border-border p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Tiêu đề bài viết *</label>
            <input type="text" name="title" required value="<?= e($isEdit ? $news->title : '') ?>"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Slug (tự tạo nếu trống)</label>
                <input type="text" name="slug" value="<?= e($isEdit ? $news->slug : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Ngày đăng</label>
                <input type="text" name="published_at" placeholder="VD: 22 tháng 11, 2025" value="<?= e($isEdit ? $news->publishedAt : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Địa điểm</label>
                <input type="text" name="location" placeholder="VD: TP Hồ Chí Minh" value="<?= e($isEdit ? $news->location : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Mô tả ngắn</label>
            <textarea name="description" rows="3"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($isEdit ? $news->description : '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Nội dung chi tiết</label>
            <textarea name="content" rows="6"
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($isEdit ? $news->content : '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Ảnh đại diện</label>
            <input type="file" name="image_file" accept="image/*" class="text-sm">
            <input type="text" name="image" value="<?= e($isEdit ? $news->image : '') ?>" placeholder="Hoặc nhập đường dẫn ảnh"
                class="mt-2 w-full px-4 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-secondary text-white text-sm font-bold border-0 cursor-pointer">
                <?= $isEdit ? 'Cập nhật' : 'Lưu bài viết' ?>
            </button>
            <a href="<?= APP_URL ?>/admin/news" class="px-5 py-2.5 rounded-lg bg-surface text-dark text-sm font-semibold no-underline">Hủy</a>
        </div>
    </form>
</div>
