<?php
/** @var Product $product */
?>
<div class="product-desc-wrap" data-expandable>
    <?php
    $headingText = 'Mô tả sản phẩm';
    $dividerWidth = 'w-36';
    require VIEWS_PATH . '/components/ui/underline_heading.php';
    ?>

    <div class="product-desc-body" data-expandable-body>
        <div class="flex flex-col gap-4 leading-relaxed">
            <p class="m-0">
                Khi làn da chịu nhiều áp lực từ môi trường và bắt đầu xuất hiện dấu hiệu lão hóa, xỉn màu,
                <?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?> mở ra hướng tiếp cận mới – tác động kép đa
                tầng
                giúp bảo vệ hàng rào lipid, dưỡng trắng chuyên biệt và phục hồi sức sống từ bên trong.
            </p>

            <div>
                <p class="m-0 font-bold text-dark mb-1">Công dụng chính:</p>
                <p class="m-0">
                    <?= htmlspecialchars($product->description, ENT_QUOTES, 'UTF-8') ?>
                    Sản phẩm ứng dụng công nghệ màng sinh học tiên tiến giúp cấp ẩm sâu, ức chế sự hình thành sắc tố
                    melanin gây sạm nám,
                    đồng thời hỗ trợ kháng viêm, làm dịu các vùng da mụn và kích thích quá trình tái tạo tế bào da mới
                    khỏe mạnh, săn chắc chỉ sau thời gian ngắn sử dụng.
                </p>
            </div>

            <div class="w-full rounded-xl overflow-hidden my-2">
                <img src="<?= htmlspecialchars($product->gallery[1] ?? $product->image, ENT_QUOTES, 'UTF-8') ?>"
                    alt="<?= htmlspecialchars($product->name, ENT_QUOTES, 'UTF-8') ?>"
                    class="w-full h-auto object-cover block" width="760" height="420" loading="lazy" decoding="async">
            </div>

            <div>
                <p class="m-0 font-bold text-dark mb-1">Hướng dẫn sử dụng:</p>
                <p class="m-0">
                    Làm sạch da mặt, lấy một lượng vừa đủ thoa đều lên vùng mặt và cổ, vỗ nhẹ để dưỡng chất thẩm thấu
                    sâu.
                    Sử dụng đều đặn sáng và tối để đạt hiệu quả phục hồi tối ưu.
                </p>
            </div>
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