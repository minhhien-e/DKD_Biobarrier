<?php
/** @var Review|null $review */
$isEdit = $review !== null;
$action = $isEdit ? APP_URL . '/admin/reviews/update/' . (int) $review->id : APP_URL . '/admin/reviews/store';
?>
<div class="max-w-2xl bg-white rounded-xl border border-border p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Tên khách hàng *</label>
                <input type="text" name="author" required value="<?= e($isEdit ? $review->author : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>

            <div>
                <label class="block text-sm font-semibold text-dark mb-1.5">Loại khách hàng / Dịch vụ</label>
                <input type="text" name="customer_type" value="<?= e($isEdit ? $review->customer_type : '') ?>"
                    class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
            </div>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Số sao (1 - 5)</label>
            <input type="number" name="rating" min="1" max="5" value="<?= (int) ($isEdit ? $review->rating : 5) ?>"
                class="w-32 px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Nội dung đánh giá *</label>
            <textarea name="content" rows="4" required
                class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary"><?= e($isEdit ? $review->content : '') ?></textarea>
        </div>

        <div>
            <label class="block text-sm font-semibold text-dark mb-1.5">Ảnh đại diện (Avatar)</label>
            <input type="file" name="avatar_file" accept="image/*" class="text-sm">
            <input type="text" name="avatar" value="<?= e($isEdit ? $review->avatar : '') ?>" placeholder="Hoặc nhập đường dẫn ảnh"
                class="mt-2 w-full px-4 py-2 text-sm border border-gray-300 rounded-lg outline-none focus:border-secondary">
        </div>

        <div class="flex items-center gap-3 pt-2">
            <button type="submit" class="px-6 py-2.5 rounded-lg bg-secondary text-white text-sm font-bold border-0 cursor-pointer">
                <?= $isEdit ? 'Cập nhật' : 'Lưu đánh giá' ?>
            </button>
            <a href="<?= APP_URL ?>/admin/reviews" class="px-5 py-2.5 rounded-lg bg-surface text-dark text-sm font-semibold no-underline">Hủy</a>
        </div>
    </form>
</div>
