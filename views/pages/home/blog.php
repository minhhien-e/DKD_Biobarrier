<?php
/** @var News $post */
$isImageLeft = ((($index ?? 0) % 2) === 1);
?>
<article class="grid grid-cols-1 lg:grid-cols-12 items-center gap-8 lg:gap-12">
    <div class="lg:col-span-6 <?= $isImageLeft ? 'lg:order-2' : 'lg:order-1' ?>">
        <div class="flex flex-wrap items-center gap-4 mb-3">
            <?php
            $iconText = ['icon' => IMAGES_URL . '/icons/calendar.svg', 'text' => $post->publishedAt];
            require VIEWS_PATH . '/components/ui/icon_text.php';

            $iconText = ['icon' => IMAGES_URL . '/icons/location.svg', 'text' => $post->location];
            require VIEWS_PATH . '/components/ui/icon_text.php';
            ?>
        </div>

        <h3 class="mb-4 text-xl lg:text-2xl leading-snug">
            <?= e($post->title) ?>
        </h3>

        <p class="mb-7 leading-relaxed">
            <?= e($post->description) ?>
        </p>

        <?php
        $btn = [
            'text' => $t('home.read_more_articles'),
            'url' => entity_url($post),
            'variant' => 'btn-rounded-partial',
            'class' => 'btn-with-icon',
            'icon' => IMAGES_URL . '/icons/arrow.svg',
            'iconCircle' => true,
        ];
        require VIEWS_PATH . '/components/ui/button.php';
        ?>
    </div>

    <div class="lg:col-span-6 <?= $isImageLeft ? 'lg:order-1' : 'lg:order-2' ?>">
        <div class="w-full aspect-16/10 rounded-2xl img-zoom">
            <img src="<?= e($post->image) ?>"
                alt="<?= e($post->title) ?>" width="640" height="400" loading="lazy"
                decoding="async">
        </div>
    </div>
</article>
