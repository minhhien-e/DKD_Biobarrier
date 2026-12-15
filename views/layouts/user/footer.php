<?php
/**
 * Footer nhận $companyInfo từ BaseController.
 * @var ContentSection|null $companyInfo
 */
if (!isset($companyInfo) || $companyInfo === null || !$companyInfo->isVisible) {
    return;
}
$contacts = [
    $companyInfo->getMeta('address'),
    $companyInfo->getMeta('hotline'),
    $companyInfo->getMeta('email'),
];
$socials = $companyInfo->getMeta('socials', []);
$mapEmbedUrl = (string) $companyInfo->getMeta('mapEmbedUrl', '');
$copyright = (string) $companyInfo->getMeta('copyright', '');
?>
<footer class="bg-brand-gradient text-white pt-12 overflow-hidden">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex flex-col items-center text-center mb-10">
            <img src="<?= e($companyInfo->image) ?>"
                alt="<?= e($companyInfo->title) ?>"
                class="h-14 w-auto mb-3 brightness-0 invert" width="140" height="56" loading="lazy" decoding="async">
            <h2 class="m-0 text-xl lg:text-2xl font-bold text-white">
                <?= e($companyInfo->title) ?>
            </h2>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-8 lg:gap-12 pb-10">
            <div class="lg:col-span-6">
                <h3 class="m-0 mb-5 text-base lg:text-lg font-bold uppercase text-white">
                    <?= e($companyInfo->subtitle) ?>
                </h3>

                <div class="flex flex-col gap-3 mb-6">
                    <?php foreach ($contacts as $contactItem): ?>
                        <?php
                        $iconText = [
                            'icon' => $contactItem['icon'],
                            'text' => $contactItem['text'],
                            'url' => $contactItem['url'] ?? null,
                            'class' => 'text-white footer-contact-item',
                        ];
                        require VIEWS_PATH . '/components/ui/icon_text.php';
                        ?>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <?php foreach ($socials as $social): ?>
                        <?php require VIEWS_PATH . '/components/ui/social_button.php'; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="lg:col-span-6">
                <div class="w-full aspect-16/9 rounded-xl overflow-hidden shadow-md">
                    <iframe src="<?= e($mapEmbedUrl) ?>"
                        title="<?= e($t('common.map_title', ['name' => $companyInfo->title])) ?>"
                        class="w-full h-full border-0" loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen></iframe>
                </div>
            </div>
        </div>

        <div class="border-t border-white/25 py-5 text-center">
            <p class="m-0 text-small text-white">
                <?= e($copyright) ?>
            </p>
        </div>
    </div>

    <div class="footer-watermark select-none pointer-events-none text-center font-extrabold uppercase leading-none"
        aria-hidden="true">
        DKD BIOBARRIER
    </div>
</footer>

