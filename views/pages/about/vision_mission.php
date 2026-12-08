<?php
/** @var ContentSection $visionMission */
?>
<?php foreach ($visionMission->getMeta('items', []) as $index => $item): ?>
    <?php
    $isImageLeft = ($index % 2 === 0);
    $sectionBg = $isImageLeft ? 'bg-white' : 'bg-surface';
    ?>
    <section class="<?= $sectionBg ?> py-12 lg:py-16">
        <div class="max-w-7xl mx-auto px-4">
            <div class="grid grid-cols-1 lg:grid-cols-12 items-center gap-8 lg:gap-12">
                <div class="lg:col-span-6 <?= $isImageLeft ? 'lg:order-1' : 'lg:order-2' ?>">
                    <div class="w-full aspect-16/10 rounded-tl-[36px] rounded-br-[36px] overflow-hidden img-zoom">
                        <img src="<?= htmlspecialchars($item['image'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>" width="640" height="400"
                            loading="lazy" decoding="async">
                    </div>
                </div>

                <div class="lg:col-span-6 <?= $isImageLeft ? 'lg:order-2' : 'lg:order-1' ?>">
                    <div class="flex items-center gap-3 mb-5">
                        <img src="<?= htmlspecialchars($item['icon'], ENT_QUOTES, 'UTF-8') ?>" alt=""
                            class="w-9 h-9 object-contain shrink-0" width="36" height="36" loading="lazy"
                            aria-hidden="true">
                        <h2 class="m-0 uppercase">
                            <?= htmlspecialchars($item['title'], ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                    </div>

                    <div class="flex flex-col gap-3">
                        <?php foreach ($item['paragraphs'] as $p): ?>
                            <p class="m-0 leading-relaxed">
                                <?= htmlspecialchars($p, ENT_QUOTES, 'UTF-8') ?>
                            </p>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </div>
    </section>
<?php endforeach; ?>