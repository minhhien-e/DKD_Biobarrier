<?php
/** @var ContentSection $register */
$registerImageUrl = (string) $register->getMeta('imageUrl', '');
?>
<div class="w-full grid grid-cols-1 lg:grid-cols-2 overflow-hidden">
    <div class="w-full h-full">
        <a href="<?= htmlspecialchars($registerImageUrl, ENT_QUOTES, 'UTF-8') ?>" class="block w-full h-full">
            <img src="<?= htmlspecialchars($register->image, ENT_QUOTES, 'UTF-8') ?>" alt="Đăng ký nhận tin"
                class="w-full h-full object-cover block" width="960" height="540" loading="lazy" decoding="async">
        </a>
    </div>

    <div class="bg-brand-gradient flex items-center justify-center px-4 py-9 sm:px-8 sm:py-14">
        <div class="w-full max-w-[460px]">
            <h2 class="mb-8 text-white uppercase">ĐĂNG KÝ NHẬN TIN</h2>

            <form action="<?= APP_URL ?>/dang-ky-nhan-tin" method="POST" class="flex flex-col gap-4">
                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/user.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="text" name="fullname" placeholder="Nhập họ và tên" aria-label="Họ và tên"
                        autocomplete="name" required>
                </div>

                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/phone.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="tel" name="phone" placeholder="Nhập số điện thoại" aria-label="Số điện thoại"
                        autocomplete="tel" required>
                </div>

                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/mail.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="email" name="email" placeholder="Nhập email" aria-label="Email" autocomplete="email">
                </div>

                <div class="input-outline">
                    <img src="<?= IMAGES_URL ?>/icons/description.svg" alt="" width="18" height="18" loading="lazy"
                        aria-hidden="true">
                    <input type="text" name="description" placeholder="Nhập mô tả" aria-label="Mô tả">
                </div>

                <?php
                $btn = [
                    'text' => 'GỬI THÔNG TIN ĐĂNG KÝ',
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