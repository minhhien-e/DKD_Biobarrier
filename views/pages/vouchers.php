<?php
$allOptions = $options ?? [];
$savedCount = count(array_filter($allOptions, static fn(array $v): bool => !empty($v['saved'])));
$visibleOptions = $savedOnly
    ? array_values(array_filter($allOptions, static fn(array $v): bool => !empty($v['saved'])))
    : $allOptions;
$productNames = $productNames ?? [];
?>
<section class="max-w-6xl mx-auto px-4 py-10 lg:py-14" data-voucher-filter>
    <header class="mb-6 pb-5 border-b border-border">
        <h1 class="m-0 text-2xl lg:text-3xl font-bold text-dark">Kho voucher</h1>
        <p class="m-0 mt-1.5 text-sm text-paragraph">Chọn ưu đãi yêu thích và lưu vào ví để áp dụng nhanh khi thanh toán.</p>
    </header>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <nav aria-label="Kho voucher" class="inline-flex items-center p-1 rounded-full bg-bg-soft border border-border/60">
            <a href="<?= e(public_url('/voucher')) ?>"
                class="px-4 py-1.5 rounded-full text-sm font-semibold no-underline transition <?= !$savedOnly ? 'bg-primary text-white shadow-sm' : 'text-dark hover:text-secondary' ?>"
                <?= !$savedOnly ? 'aria-current="page"' : '' ?>>
                Khám phá
            </a>
            <a href="<?= e(public_url('/voucher') . '?tab=saved') ?>"
                class="inline-flex items-center gap-1.5 px-4 py-1.5 rounded-full text-sm font-semibold no-underline transition <?= $savedOnly ? 'bg-primary text-white shadow-sm' : 'text-dark hover:text-secondary' ?>"
                <?= $savedOnly ? 'aria-current="page"' : '' ?>>
                <span>Ví của tôi</span>
                <span class="px-1.5 py-0.5 rounded-full text-[11px] leading-none <?= $savedOnly ? 'bg-white/20 text-white' : 'bg-white text-secondary' ?>"><?= $savedCount ?></span>
            </a>
        </nav>

        <div class="w-full sm:w-72">
            <input
                type="search"
                data-search
                placeholder="Tìm mã hoặc tên voucher..."
                aria-label="Tìm mã hoặc tên voucher"
                class="w-full px-3.5 py-2 text-sm text-dark bg-white border border-border rounded-xl outline-none focus:border-secondary transition"
            >
        </div>
    </div>

    <?php if ($savedOnly): ?>
        <p class="m-0 mb-4 text-xs text-paragraph">
            <?= !empty($isLoggedIn) ? 'Ví voucher được đồng bộ theo tài khoản của bạn.' : 'Vui lòng đăng nhập để lưu và sử dụng ví voucher.' ?>
        </p>
    <?php endif; ?>
    <?php if (!empty($notice)): ?>
        <p role="status" class="m-0 mb-4 px-4 py-2.5 rounded-xl bg-emerald-50 border border-emerald-200 text-sm font-medium text-emerald-800">
            <?= e($notice) ?>
        </p>
    <?php endif; ?>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <?php foreach ($visibleOptions as $v): ?>
            <?php
                $code = (string) ($v['coupon_code'] ?? '');
                $name = (string) ($v['name'] ?? '');
                $isSaved = !empty($v['saved']);
                $desc = $promotionDisplay->describe($v, $productNames);
            ?>
            <article id="voucher-<?= (int) $v['id'] ?>"
                data-voucher-card
                data-filter-text="<?= e($name . ' ' . $code) ?>"
                class="flex bg-white rounded-2xl border border-border shadow-sm hover:shadow-md hover:border-secondary/40 transition overflow-hidden">
                <div class="w-28 sm:w-32 shrink-0 bg-bg-soft border-r border-dashed border-secondary/30 p-3 flex flex-col items-center justify-center text-center gap-0.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wide text-secondary"><?= e($desc['faceTop']) ?></span>
                    <strong class="text-lg sm:text-xl font-extrabold text-primary leading-tight"><?= e($desc['faceMain']) ?></strong>
                </div>

                <div class="flex-1 min-w-0 p-4 flex flex-col justify-between gap-3">
                    <div class="flex flex-col gap-1.5">
                        <div class="flex items-start justify-between gap-2">
                            <h2 class="m-0 text-sm sm:text-base font-bold text-dark leading-snug truncate"><?= e($name) ?></h2>
                            <button type="button" data-copy-code="<?= e($code) ?>" title="Sao chép mã"
                                class="shrink-0 px-2 py-0.5 rounded-md bg-surface border border-dashed border-secondary/40 font-mono text-xs font-bold text-secondary cursor-pointer hover:bg-bg-soft transition">
                                <?= e($code) ?>
                            </button>
                        </div>
                        <p class="m-0 text-xs sm:text-sm text-paragraph leading-relaxed"><?= e($desc['headline']) ?></p>
                    </div>

                    <footer class="pt-2.5 border-t border-border/60 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] text-paragraph">
                            <?= !empty($v['ends_at']) ? 'HSD: ' . e(date('d/m/Y', strtotime((string) $v['ends_at']))) : 'Không giới hạn' ?>
                        </span>

                        <?php if ($isSaved): ?>
                            <div class="inline-flex items-center gap-2">
                                <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-semibold">✓ Đã lưu</span>
                                <a href="<?= e(public_url('/thanh-toan')) ?>" class="text-xs font-bold text-secondary no-underline hover:underline">
                                    Dùng ngay →
                                </a>
                            </div>
                        <?php elseif (empty($isLoggedIn)): ?>
                            <a href="<?= e(public_url('/dang-nhap') . '?' . http_build_query(['return' => public_url('/voucher')])) ?>"
                                class="px-3.5 py-1.5 rounded-lg bg-bg-soft text-secondary border border-secondary/30 text-xs font-bold no-underline hover:bg-secondary hover:text-white transition">
                                Đăng nhập để lưu
                            </a>
                        <?php else: ?>
                            <form method="post" action="<?= e(public_url('/voucher/luu')) ?>" class="m-0">
                                <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
                                <input type="hidden" name="id" value="<?= (int) $v['id'] ?>">
                                <button type="submit" aria-label="Lưu voucher <?= e($code) ?>"
                                    class="px-3.5 py-1.5 rounded-lg bg-secondary text-white text-xs font-bold border-0 cursor-pointer hover:opacity-90 transition">
                                    Lưu vào ví
                                </button>
                            </form>
                        <?php endif; ?>
                    </footer>
                </div>
            </article>
        <?php endforeach; ?>
    </div>

    <div data-empty role="status" class="mt-4 p-8 rounded-2xl bg-bg-soft/60 border border-border text-center text-sm text-paragraph <?= !empty($visibleOptions) ? 'hidden' : '' ?>">
        <p class="m-0"><?= $savedOnly ? 'Chưa có voucher nào trong ví của bạn.' : 'Chưa có voucher phù hợp.' ?></p>
        <?php if ($savedOnly): ?>
            <a href="<?= e(public_url('/voucher')) ?>" class="inline-block mt-2 text-xs font-bold text-secondary no-underline hover:underline">
                Khám phá ưu đãi →
            </a>
        <?php endif; ?>
    </div>
</section>

<script>
(() => {
    const normalize = (str) => String(str || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'd')
        .toLocaleLowerCase()
        .trim();

    const searchInput = document.querySelector('[data-voucher-filter] [data-search]');
    const cards = Array.from(document.querySelectorAll('[data-voucher-card]'));
    const emptyEl = document.querySelector('[data-voucher-filter] [data-empty]');

    const applyFilter = () => {
        const q = normalize(searchInput?.value || '');
        let visible = 0;
        cards.forEach((card) => {
            const match = q === '' || normalize(card.dataset.filterText).includes(q);
            card.style.display = match ? '' : 'none';
            if (match) visible++;
        });
        if (emptyEl) {
            emptyEl.style.display = visible > 0 ? 'none' : '';
            emptyEl.classList.toggle('hidden', visible > 0);
        }
    };

    searchInput?.addEventListener('input', applyFilter);
    searchInput?.addEventListener('search', applyFilter);

    document.querySelectorAll('[data-copy-code]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const code = btn.dataset.copyCode || '';
            if (!code) return;
            navigator.clipboard?.writeText(code).catch(() => {});
            btn.textContent = '✓ Đã chép';
            setTimeout(() => { btn.textContent = code; }, 1400);
        });
    });
})();
</script>
