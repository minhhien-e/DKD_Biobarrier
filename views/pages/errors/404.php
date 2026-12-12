<?php
$errorMessage = $errorMessage ?? $t('common.error.not_found_message');
?>
<section class="max-w-7xl mx-auto px-4 py-20 lg:py-28">
    <div class="max-w-xl mx-auto text-center flex flex-col items-center gap-5">
        <p class="m-0 font-extrabold text-primary leading-none text-[clamp(72px,14vw,140px)]">
            404
        </p>

        <h1 class="m-0 font-bold text-secondary text-2xl lg:text-3xl uppercase">
            <?= e($t('common.error.not_found')) ?>
        </h1>

        <p class="m-0 leading-relaxed">
            <?= e($errorMessage) ?>
        </p>

        <div class="mt-3">
            <?php
            $btn = [
                'text' => $t('common.error.back_home'),
                'url' => public_url('/'),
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
