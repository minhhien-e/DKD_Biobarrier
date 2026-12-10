<?php
/** @var Product $product */
$headingText = 'Mô tả sản phẩm';
$dividerWidth = 'w-36';
?>
<div class="product-desc-wrap" data-expandable>
    <?php require VIEWS_PATH . '/components/ui/underline_heading.php'; ?>
    <div class="product-desc-body" data-expandable-body>
        <div class="product-description rich-text-content" data-expandable-long>
            <?= $product->getDescriptionHtml() ?>
        </div>
        <div class="product-desc-fade" data-expandable-fade aria-hidden="true"></div>
    </div>
    <div class="product-desc-actions flex justify-center">
        <button type="button" data-expandable-btn aria-expanded="false"
            class="btn btn-rounded-partial btn-with-icon product-desc-toggle">
            <span data-expandable-label>Xem thêm bài viết</span>
            <span class="btn-icon-circle product-desc-arrow" aria-hidden="true">
                <img src="<?= IMAGES_URL ?>/icons/arrow.svg" alt="" width="16" height="16">
            </span>
        </button>
    </div>
</div>
