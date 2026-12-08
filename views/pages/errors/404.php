<?php
$errorMessage = $errorMessage ?? 'Trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.';
?>
<section class="max-w-7xl mx-auto px-4 py-20 lg:py-28">
    <div class="max-w-xl mx-auto text-center flex flex-col items-center gap-5">
        <p class="m-0 font-extrabold text-primary leading-none text-[clamp(72px,14vw,140px)]">
            404
        </p>

        <h1 class="m-0 font-bold text-secondary text-2xl lg:text-3xl uppercase">
            Không tìm thấy trang
        </h1>

        <p class="m-0 leading-relaxed">
            <?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?>
        </p>

        <div class="mt-3">
            <?php
            $btn = [
                'text' => 'Quay về trang chủ',
                'url' => APP_URL . '/',
                'variant' => 'btn-rounded-partial',
                'class' => 'btn-with-icon',
                'icon' => IMAGES_URL . '/icons/arrow.svg',
                'iconCircle' => true,
            ];
            require VIEWS_PATH . '/components/ui/button.php';
            ?>
        </div>
    </div>
</section>