<?php
/** @var ContentSection $journey */
$milestones = $journey->getMeta('milestones', []);
$active = $milestones[0];
?>
<section class="bg-brand-gradient text-white py-14 lg:py-20" data-timeline
    data-timeline-items="<?= htmlspecialchars(json_encode($milestones, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>">
    <div class="max-w-7xl mx-auto px-4">
        <h2 class="mb-10 text-center text-white uppercase">Câu chuyện hành trình của DKD</h2>

        <div class="relative overflow-x-auto pb-4 mb-6">
            <div class="relative flex items-end justify-between min-w-[680px] px-4">
                <div class="absolute left-0 right-0 bottom-2.5 bg-white pointer-events-none"
                    style="height: 1.5px; opacity: 0.75;" aria-hidden="true"></div>

                <?php foreach ($milestones as $idx => $item): ?>
                    <?php $isFirst = ($idx === 0); ?>
                    <button type="button" data-timeline-dot="<?= $idx ?>"
                        class="relative z-10 flex flex-col items-center gap-3 bg-transparent border-0 cursor-pointer text-white transition-opacity <?= $isFirst ? 'opacity-100 font-bold' : 'opacity-80 hover:opacity-100 font-medium' ?>">
                        <span
                            class="text-sm sm:text-base"><?= htmlspecialchars((string) $item['year'], ENT_QUOTES, 'UTF-8') ?></span>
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
            <?= htmlspecialchars($active['title'], ENT_QUOTES, 'UTF-8') ?>
        </h3>

        <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-8 lg:gap-12">
            <div class="lg:col-span-6 flex flex-col gap-4" data-timeline-paragraphs>
                <?php foreach ($active['paragraphs'] as $p): ?>
                    <p class="m-0 text-white leading-relaxed">
                        <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endforeach; ?>
            </div>

            <div class="lg:col-span-6">
                <div class="w-full aspect-16/10 border-2 border-white overflow-hidden shadow-lg bg-white">
                    <img data-timeline-image src="<?= htmlspecialchars($active['image'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($active['title'], ENT_QUOTES, 'UTF-8') ?>"
                        class="w-full h-full object-cover block" width="640" height="400" loading="lazy"
                        decoding="async">
                </div>
            </div>
        </div>
    </div>
</section>