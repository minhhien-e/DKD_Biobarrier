<?php
$allOptions = $options ?? [];
$savedCount = count(array_filter($allOptions, static fn(array $v): bool => !empty($v['saved'])));
$visibleOptions = $savedOnly
    ? array_values(array_filter($allOptions, static fn(array $v): bool => !empty($v['saved'])))
    : $allOptions;
$productNames = $productNames ?? [];
?>
<link rel="stylesheet" href="<?= e(CSS_URL . '/vouchers.css') ?>">
<section class="voucher-page" data-voucher-filter>
    <header class="voucher-heading">
        <h1>Kho voucher</h1>
        <p>Chọn ưu đãi yêu thích và lưu vào ví để áp dụng nhanh khi đặt hàng.</p>
    </header>
    <div class="voucher-toolbar">
        <nav aria-label="Kho voucher">
            <a href="<?= e(public_url('/voucher')) ?>" <?= !$savedOnly ? 'aria-current="page"' : '' ?>>Khám phá</a>
            <a href="<?= e(public_url('/voucher') . '?tab=saved') ?>" <?= $savedOnly ? 'aria-current="page"' : '' ?>>
                Ví của tôi <small><?= $savedCount ?></small>
            </a>
        </nav>
        <input type="search" data-search placeholder="Tìm mã hoặc tên voucher..." aria-label="Tìm mã hoặc tên voucher"
            class="min-w-[260px]">
    </div>
    <?php if ($savedOnly): ?>
        <p class="voucher-note">Ví voucher được lưu theo trình duyệt trên thiết bị này.</p><?php endif; ?>
    <?php if (!empty($notice)): ?>
        <p role="status" class="voucher-note"><?= e($notice) ?></p><?php endif; ?>
    <div class="voucher-grid">
        <?php foreach ($visibleOptions as $v): ?>
            <?php
            $code = (string) ($v['coupon_code'] ?? '');
            $name = (string) ($v['name'] ?? '');
            $isSaved = !empty($v['saved']);
            $desc = $promotionDisplay->describe($v, $productNames);
            ?>
            <article id="voucher-<?= (int) $v['id'] ?>" class="voucher-ticket"
                data-filter-text="<?= e($name . ' ' . $code . ' ' . $desc['headline']) ?>">
                <div class="voucher-face">
                    <span><?= e($desc['faceTop']) ?></span>
                    <strong><?= e($desc['faceMain']) ?></strong>
                </div>
                <div class="voucher-body">
                    <h2><?= e($name) ?></h2>
                    <p class="font-semibold text-dark"><?= e($desc['headline']) ?></p>
                    <p><?= e($desc['detail']) ?></p>
                    <code><?= e($code) ?></code>
                    <footer>
                        <small><?= !empty($v['ends_at']) ? 'Hạn dùng: ' . e(date('H:i · d/m/Y', strtotime((string) $v['ends_at']))) : 'Không giới hạn thời gian' ?></small>
                        <?php if ($isSaved): ?>
                            <span>✓ Đã lưu vào ví</span>
                        <?php else: ?>
                            <form method="post" action="<?= e(public_url('/voucher/luu')) ?>">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                <button class="voucher-save" aria-label="Lưu voucher <?= e($code) ?>">Lưu vào ví</button>
                            </form>
                        <?php endif; ?>
                    </footer>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <p class="voucher-empty" data-empty role="status" <?= !empty($visibleOptions) ? 'hidden' : '' ?>>
        <?= $savedOnly ? 'Chưa có voucher nào trong ví của bạn.' : 'Chưa có voucher phù hợp.' ?>
        <?php if ($savedOnly): ?><a href="<?= e(public_url('/voucher')) ?>">Khám phá ưu đãi</a><?php endif; ?>
    </p>
</section>
<script>
    document.querySelector('[data-voucher-filter] [data-search]')?.addEventListener('input', (e) => {
        const q = e.target.value.trim().toLocaleLowerCase();
        let visible = 0;
        document.querySelectorAll('.voucher-ticket[data-filter-text]').forEach((card) => {
            const match = q === '' || card.dataset.filterText.toLocaleLowerCase().includes(q);
            card.hidden = !match;
            if (match) visible++;
        });
        const empty = document.querySelector('[data-empty]');
        if (empty) empty.hidden = visible > 0;
    });
</script>