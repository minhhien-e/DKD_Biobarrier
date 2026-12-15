<?php
/** @var ContentSection|null $register */
if (!isset($register) || !$register->isVisible) {
    return;
}
$registerImageUrl = (string) $register->getMeta('imageUrl', '');
$registerTitle = trim($register->title) !== '' ? $register->title : $t('contact.newsletter.title');
$registerSubmitText = trim((string) $register->getMeta('submitText', '')) ?: $t('contact.newsletter.submit');
$registerFormType = trim((string) $register->getMeta('formType', '')) ?: 'newsletter';
?>
<div class="w-full grid grid-cols-1 lg:grid-cols-2 overflow-hidden">
    <div class="w-full h-full">
        <a href="<?= e($registerImageUrl) ?>" class="block w-full h-full">
            <img src="<?= e($register->image) ?>" alt="<?= e($t('contact.newsletter.label')) ?>"
                class="w-full h-full object-cover block" width="960" height="540" loading="lazy" decoding="async">
        </a>
    </div>

    <div class="bg-brand-gradient flex items-center justify-center px-4 py-9 sm:px-8 sm:py-14">
        <div class="w-full max-w-[460px]">
            <h2 class="mb-8 text-white uppercase"><?= e($registerTitle) ?></h2>

            <form action="<?= e(public_url('/dang-ky-nhan-tin')) ?>" method="POST" class="flex flex-col gap-4">
                <input type="hidden" name="type" value="<?= e($registerFormType) ?>">
                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/user.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="text" name="fullname" autocomplete="name"
                        placeholder="<?= e($t('contact.name.placeholder')) ?>"
                        aria-label="<?= e($t('contact.name.label')) ?>" autocomplete="name" required>
                </div>

                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/phone.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="tel" name="phone" autocomplete="tel"
                        placeholder="<?= e($t('contact.phone.placeholder')) ?>"
                        aria-label="<?= e($t('contact.phone.label')) ?>" autocomplete="tel" required>
                </div>

                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/mail.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="email" name="email" placeholder="<?= e($t('contact.email_placeholder')) ?>"
                        aria-label="<?= e($t('common.email')) ?>" autocomplete="email">
                </div>

                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/description.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="text" name="description" placeholder="<?= e($t('contact.description_placeholder')) ?>"
                        aria-label="<?= e($t('common.description')) ?>">
                </div>

                <?php
                $btn = [
                    'text' => $registerSubmitText,
                    'variant' => 'btn-square',
                    'class' => 'w-full py-3.5 px-5 rounded-[10px] bg-white text-secondary font-bold text-[15px] uppercase transition hover:opacity-90',
                    'type' => 'submit',
                ];
                require VIEWS_PATH . '/components/ui/button.php';
                ?>
            </form>
        </div>
    </div>
</div>