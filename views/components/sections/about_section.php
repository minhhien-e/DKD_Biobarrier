<?php
/** @var ContentSection $about */
?>
<div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-8 lg:gap-12 py-12 lg:py-16">
    <div class="lg:col-span-5 w-full rounded img-zoom">
        <img src="<?= e($about->image) ?>"
            alt="Về DKD Bio Barrier" width="600" height="450" loading="lazy" decoding="async">
    </div>

    <div class="lg:col-span-7">
        <h2 class="mb-5">Về DKD Bio Barrier</h2>

        <?php foreach ($about->paragraphs as $paragraph): ?>
            <p class="mb-4 leading-relaxed"><?= e($paragraph) ?></p>
        <?php endforeach; ?>

        <blockquote class="quote-block">
            <p><?= e($about->quote) ?></p>
        </blockquote>

        <div class="mb-6">
            <h3 class="mb-1.5 text-lg lg:text-xl uppercase"><?= e((string) $about->getMeta('authorName')) ?></h3>
            <p class="m-0"><?= e((string) $about->getMeta('authorRole')) ?></p>
        </div>

        <?php
        $btn = [
            'text' => 'Về chúng tôi',
            'url' => APP_URL . '/gioi-thieu',
            'variant' => 'btn-rounded-partial',
            'class' => 'btn-with-icon',
            'icon' => IMAGES_URL . '/icons/arrow.svg',
            'iconCircle' => true,
        ];
        require VIEWS_PATH . '/components/ui/button.php';
        ?>
    </div>
</div>

