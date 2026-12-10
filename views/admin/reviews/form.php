<?php
/** @var Review|null $review */
$isEdit = $review !== null;
$selectedProductId = $isEdit ? $review->productId : ($selectedProductId ?? null);
$action = $isEdit ? APP_URL . '/admin/reviews/update/' . (int) $review->id : APP_URL . '/admin/reviews/store';
?>
<div class="max-w-2xl admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label">Tên khách hàng *</label>
                <input type="text" name="author" required value="<?= e($isEdit ? $review->author : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label">Loại khách hàng / Dịch vụ</label>
                <input type="text" name="customer_type" value="<?= e($isEdit ? $review->customer_type : '') ?>" class="admin-input">
            </div>
        </div>

        <label>
            <span class="admin-label">Sản phẩm được đánh giá</span>
            <select name="product_id" class="admin-input">
                <option value="">Đánh giá chung</option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product->id ?>" <?= $selectedProductId === $product->id ? 'selected' : '' ?>>
                        <?= e($product->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div>
            <label class="admin-label">Số sao (1 - 5)</label>
            <input type="number" name="rating" min="1" max="5" value="<?= (int) ($isEdit ? $review->rating : 5) ?>" class="admin-input w-32">
        </div>

        <div>
            <label class="admin-label">Nội dung đánh giá *</label>
            <textarea name="content" rows="4" data-rich-text required class="admin-input"><?= e($isEdit ? $review->content : '') ?></textarea>
        </div>

        <?php
        $pickerLabel = 'Ảnh đại diện (Avatar)';
        $pickerFileName = 'avatar_file';
        $pickerHiddenName = 'avatar';
        $pickerValue = $isEdit ? $review->avatar : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php
        $submitLabel = $isEdit ? 'Cập nhật' : 'Lưu đánh giá';
        $cancelUrl = APP_URL . '/admin/reviews' . ($selectedProductId !== null ? '?product_id=' . $selectedProductId : '');
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
