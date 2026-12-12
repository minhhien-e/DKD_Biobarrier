<?php
/** @var Review|null $review */
$isEdit = $review !== null;
$selectedProductId = $isEdit ? $review->productId : ($selectedProductId ?? null);
$action = $isEdit ? APP_URL . '/admin/reviews/update/' . (int) $review->id : APP_URL . '/admin/reviews/store';
?>
<div class="w-full admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label"><?= e($t('admin.customer_name')) ?></label>
                <input type="text" name="author" required value="<?= e($isEdit ? $review->author : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label"><?= e($t('admin.customer_type')) ?></label>
                <input type="text" name="customer_type" value="<?= e($isEdit ? $review->customer_type : '') ?>" class="admin-input">
            </div>
        </div>

        <label>
            <span class="admin-label"><?= e($t('admin.review_product')) ?></span>
            <select name="product_id" class="admin-input">
                <option value=""><?= e($t('admin.general_review')) ?></option>
                <?php foreach ($products as $product): ?>
                    <option value="<?= (int) $product->id ?>" <?= $selectedProductId === $product->id ? 'selected' : '' ?>>
                        <?= e($product->name) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </label>

        <div>
            <label class="admin-label"><?= e($t('admin.rating')) ?></label>
            <input type="number" name="rating" min="1" max="5" value="<?= (int) ($isEdit ? $review->rating : 5) ?>" class="admin-input w-32">
        </div>

        <div>
            <label class="admin-label"><?= e($t('admin.review_body')) ?></label>
            <input type="text" name="content" required value="<?= e($isEdit ? $review->getContentText() : '') ?>" class="admin-input">
        </div>

        <?php
        $pickerLabel = $t('admin.avatar');
        $pickerFileName = 'avatar_file';
        $pickerHiddenName = 'avatar';
        $pickerValue = $isEdit ? $review->avatar : '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php
        $submitLabel = $isEdit ? $t('admin.update') : $t('admin.save_review');
        $cancelUrl = APP_URL . '/admin/reviews' . ($selectedProductId !== null ? '?product_id=' . $selectedProductId : '');
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
