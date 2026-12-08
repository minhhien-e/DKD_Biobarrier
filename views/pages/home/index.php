<section class="w-full overflow-hidden leading-none">
    <h1 class="sr-only"><?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?></h1>
    <img src="<?= htmlspecialchars($banner->image, ENT_QUOTES, 'UTF-8') ?>"
        alt="<?= htmlspecialchars(APP_NAME, ENT_QUOTES, 'UTF-8') ?> Banner"
        class="w-full h-auto block object-cover object-center" width="1920" height="720" fetchpriority="high"
        decoding="async">
</section>

<section class="max-w-7xl mx-auto px-4">
    <?php require VIEWS_PATH . '/components/sections/about_section.php'; ?>
</section>

<section class="max-w-7xl mx-auto px-4">
    <div class="py-12">
        <h2 class="mb-8 text-center uppercase">Giải pháp cho từng vấn đề da</h2>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mobile-scroll-row">
            <?php foreach ($skinCategories as $category): ?>
                <div class="flex flex-col gap-5">
                    <?php require __DIR__ . '/skin_card.php'; ?>

                    <div class="flex flex-col gap-4">
                        <?php foreach ($category->products as $product): ?>
                            <?php require __DIR__ . '/product_item.php'; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<?php require VIEWS_PATH . '/components/sections/skin_care_section.php'; ?>

<section>
    <?php require __DIR__ . '/register_form.php'; ?>
</section>

<?php require VIEWS_PATH . '/components/sections/patents_section.php'; ?>

<section class="max-w-7xl mx-auto px-4">
    <div class="py-12 lg:py-16">
        <h2 class="mb-10 uppercase">Blog làm đẹp</h2>

        <div class="flex flex-col gap-12 lg:gap-16 mobile-scroll-row">
            <?php foreach ($blogs as $index => $post): ?>
                <?php require __DIR__ . '/blog.php'; ?>
            <?php endforeach; ?>
        </div>

        <div class="mt-12 flex justify-center">
            <?php
            $btn = [
                'text' => 'Xem tất cả bài viết',
                'url' => APP_URL . '/tin-tuc',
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

<?php require VIEWS_PATH . '/components/sections/reviews_section.php'; ?>