<?php
/** @var ContentSection|null $journey */
if (!isset($journey) || $journey === null || !$journey->isVisible) {
    return;
}
$milestones = $journey->getMeta('milestones', []);
if ($milestones === []) {
    return;
}
$active = $milestones[0];
?>
<section class="bg-brand-gradient text-white py-14 lg:py-20" data-timeline
    data-timeline-image-label="<?= e($t('about.journey')) ?>"
    data-timeline-items="<?= e(json_encode($milestones, JSON_UNESCAPED_UNICODE)) ?>">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="mb-10 text-center text-white uppercase"><?= e($t('about.journey')) ?></h2>

        <div class="relative overflow-x-auto no-scrollbar pb-4 mb-6">
            <div class="relative flex items-end justify-between min-w-[680px] px-4">
                <div class="absolute left-0 right-0 bottom-2.5 bg-white pointer-events-none"
                    style="height: 1.5px; opacity: 0.75;" aria-hidden="true"></div>

                <?php foreach ($milestones as $idx => $item): ?>
                    <?php $isFirst = ($idx === 0); ?>
                    <button type="button" data-timeline-dot="<?= $idx ?>"
                        class="relative z-10 flex flex-col items-center gap-3 bg-transparent border-0 cursor-pointer text-white transition-opacity <?= $isFirst ? 'opacity-100 font-bold' : 'opacity-80 hover:opacity-100 font-medium' ?>">
                        <span
                            class="text-sm sm:text-base"><?= e((string) $item['year']) ?></span>
                        <span data-timeline-tick
                            class="block bg-white transition-all <?= $isFirst ? 'w-1 h-5' : 'w-[1px] h-5 opacity-75' ?>"></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <?php
        $year = $active['year'];
        require __DIR__ . '/timeline_year.php';
        ?>

        <h3 data-timeline-title class="mt-2 mb-10 text-center text-white text-xl lg:text-2xl font-bold uppercase">
            <?= e($active['title']) ?>
        </h3>

        <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-8 lg:gap-12">
            <div class="lg:col-span-6 flex flex-col gap-4" data-timeline-paragraphs>
                <?php foreach ($active['paragraphs'] as $p): ?>
                    <p class="m-0 text-white leading-relaxed">
                        <?= e($p) ?>
                    </p>
                <?php endforeach; ?>
            </div>

            <div class="lg:col-span-6">
                <div class="w-full aspect-16/10 overflow-hidden">
                    <img data-timeline-image src="<?= e($active['image']) ?>"
                        alt="<?= e($active['title']) ?>"
                        class="w-full h-full object-cover block" width="640" height="400" loading="lazy"
                        decoding="async">
                </div>
            </div>
        </div>
    </div>
</section>
