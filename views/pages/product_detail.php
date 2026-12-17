<?php
/**
 * Trang chi tiết sản phẩm (/san-pham/{slug}).
 * @var list<BreadcrumbItem> $breadcrumbs
 * @var Product $product
 * @var Product[] $relatedProducts
 */
$gallery = $product->gallery;
?>
<section class="max-w-7xl mx-auto px-4 pb-16">
    <?php require VIEWS_PATH . '/components/ui/breadcrumb.php'; ?>

    <!-- Chi tiết sản phẩm: Trái thông tin & form, Phải ảnh + gallery tròn -->
    <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-8 lg:gap-12 py-6">
        <div class="lg:col-span-6 flex flex-col gap-5">
            <h1 class="m-0 leading-tight uppercase">
                <?= e($product->name) ?>
            </h1>

            <?php
            $variants = $variants ?? [];
            $keyOrder = $product->group->attributeKeyOrder;
            $valOrder = $product->group->attributeValueOrder;
            if (count($variants) > 1 && ($keyOrder !== [] || $valOrder !== [])) {
                $valRank = array_flip($valOrder);
                $keyRank = array_flip($keyOrder);
                usort($variants, static function (ProductVariant $a, ProductVariant $b) use ($keyRank, $valRank): int {
                    $buildTuple = static function (ProductVariant $v) use ($keyRank, $valRank): array {
                        $ids = is_array($v->group->attributeIds) ? array_values($v->group->attributeIds) : [];
                        $entries = [];
                        $pos = 0;
                        foreach (($v->attributes ?? []) as $k => $val) {
                            $code = AttributeRepository::keyCodeFromText((string) $k);
                            $id = isset($ids[$pos]) ? (int) $ids[$pos] : 0;
                            $entries[] = [
                                'kr' => $keyRank[$code] ?? PHP_INT_MAX,
                                'vr' => $id > 0 ? ($valRank[$id] ?? PHP_INT_MAX) : PHP_INT_MAX,
                            ];
                            $pos++;
                        }
                        usort($entries, static fn(array $x, array $y): int => $x['kr'] <=> $y['kr']);
                        return array_column($entries, 'vr');
                    };
                    $ta = $buildTuple($a);
                    $tb = $buildTuple($b);
                    $max = max(count($ta), count($tb));
                    for ($i = 0; $i < $max; $i++) {
                        $va = $ta[$i] ?? PHP_INT_MAX;
                        $vb = $tb[$i] ?? PHP_INT_MAX;
                        if ($va !== $vb) {
                            return $va <=> $vb;
                        }
                    }
                    return $a->variantGroupId <=> $b->variantGroupId;
                });
            }
            $defaultVariant = $variants[0] ?? null;
            $hasDiscount = $defaultVariant !== null && $defaultVariant->hasDiscount();
            $displayPrice = ($defaultVariant !== null && $defaultVariant->price > 0)
                ? $defaultVariant->getFormattedDiscountedPrice()
                : $product->getFormattedPrice();
            $displayOriginalPrice = $hasDiscount ? $defaultVariant->getFormattedPrice() : '';
            $displayDiscountPercent = $hasDiscount ? $defaultVariant->group->discountPercent : 0;
            $defaultVariantGroupId = $defaultVariant?->variantGroupId;
            $defaultStock = $defaultVariant !== null ? $defaultVariant->group->stockQuantity : $product->group->stockQuantity;
            ?>
            <div class="flex flex-wrap items-baseline gap-3">
                <h2 class="m-0 uppercase text-dark" data-product-price-display>
                    <?= e($displayPrice) ?>
                </h2>
                <span data-product-original-price-display class="text-base text-paragraph line-through <?= $hasDiscount ? '' : 'hidden' ?>">
                    <?= e($displayOriginalPrice) ?>
                </span>
                <span data-product-discount-badge class="px-2 py-0.5 rounded bg-red-100 text-red-600 text-xs font-bold <?= $hasDiscount ? '' : 'hidden' ?>">
                    -<?= (int) $displayDiscountPercent ?>%
                </span>
            </div>

            <?php if ($variants !== []): ?>
                <?php
                $attrGroups = [];
                $attrValueIds = [];
                foreach ($variants as $v) {
                    $vAttrIds = is_array($v->group->attributeIds) ? array_values($v->group->attributeIds) : [];
                    $idxPos = 0;
                    foreach (($v->attributes ?? []) as $k => $val) {
                        $k = trim((string) $k);
                        $val = trim((string) $val);
                        if ($k !== '' && $val !== '') {
                            if (!in_array($val, $attrGroups[$k] ?? [], true)) {
                                $attrGroups[$k][] = $val;
                            }
                            if (isset($vAttrIds[$idxPos]) && !isset($attrValueIds[$k][$val])) {
                                $attrValueIds[$k][$val] = (int) $vAttrIds[$idxPos];
                            }
                        }
                        $idxPos++;
                    }
                }
                $keyOrder = $product->group->attributeKeyOrder;
                if ($keyOrder !== [] && count($attrGroups) > 1) {
                    $orderRank = array_flip($keyOrder);
                    $originalKeys = array_keys($attrGroups);
                    $originalIndex = array_flip($originalKeys);
                    uksort($attrGroups, static function (string $a, string $b) use ($orderRank, $originalIndex): int {
                        $ra = $orderRank[AttributeRepository::keyCodeFromText($a)] ?? PHP_INT_MAX;
                        $rb = $orderRank[AttributeRepository::keyCodeFromText($b)] ?? PHP_INT_MAX;
                        if ($ra !== $rb) {
                            return $ra <=> $rb;
                        }
                        return ($originalIndex[$a] ?? 0) <=> ($originalIndex[$b] ?? 0);
                    });
                }
                $valOrder = $product->group->attributeValueOrder;
                if ($valOrder !== []) {
                    $valRank = array_flip($valOrder);
                    foreach ($attrGroups as $k => &$vals) {
                        $origValIdx = array_flip($vals);
                        usort($vals, static function (string $a, string $b) use ($k, $attrValueIds, $valRank, $origValIdx): int {
                            $idA = $attrValueIds[$k][$a] ?? 0;
                            $idB = $attrValueIds[$k][$b] ?? 0;
                            $ra = $idA > 0 ? ($valRank[$idA] ?? PHP_INT_MAX) : PHP_INT_MAX;
                            $rb = $idB > 0 ? ($valRank[$idB] ?? PHP_INT_MAX) : PHP_INT_MAX;
                            if ($ra !== $rb) {
                                return $ra <=> $rb;
                            }
                            return ($origValIdx[$a] ?? 0) <=> ($origValIdx[$b] ?? 0);
                        });
                    }
                    unset($vals);
                }
                $defaultAttrs = $defaultVariant?->attributes ?? [];
                ?>
                <div class="flex flex-col gap-3" data-variant-selector>
                    <!-- Hidden canonical variant buttons for cart/price/gallery sync -->
                    <div class="<?= $attrGroups !== [] ? 'hidden' : 'flex flex-wrap gap-2' ?>" data-variant-canonical-list>
                        <?php foreach ($variants as $idx => $variant): ?>
                            <?php
                            $vHasDiscount = $variant->hasDiscount();
                            $vPrice = $variant->price > 0 ? $variant->getFormattedDiscountedPrice() : $product->getFormattedPrice();
                            $vOriginalPrice = $vHasDiscount ? $variant->getFormattedPrice() : '';
                            $vDiscount = $vHasDiscount ? $variant->group->discountPercent : 0;
                            ?>
                            <button type="button"
                                data-variant-option
                                data-variant-attrs="<?= e(json_encode($variant->attributes ?? [], JSON_UNESCAPED_UNICODE)) ?>"
                                data-variant-image="<?= e(seo_absolute_url($variant->group->image) ?: ($gallery[0] ?? $product->image)) ?>"
                                data-variant-group-id="<?= (int) $variant->variantGroupId ?>"
                                data-variant-price="<?= e($vPrice) ?>"
                                data-variant-original-price="<?= e($vOriginalPrice) ?>"
                                data-variant-discount="<?= (int) $vDiscount ?>"
                                data-variant-stock="<?= (int) $variant->group->stockQuantity ?>"
                                class="px-4 py-2 rounded-lg border text-sm font-semibold cursor-pointer transition-colors <?= $idx === 0 ? 'bg-secondary text-white border-secondary' : 'bg-white text-dark border-border hover:border-secondary hover:text-secondary' ?>">
                                <?= e($variant->getDisplayLabel()) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <?php if ($attrGroups !== []): ?>
                        <?php foreach ($attrGroups as $attrKey => $attrValues): ?>
                            <div class="flex flex-col gap-1.5" data-attr-group-row="<?= e($attrKey) ?>">
                                <span class="text-xs font-semibold uppercase tracking-wide text-paragraph"><?= e($attrKey) ?></span>
                                <div class="flex flex-wrap gap-2">
                                    <?php foreach ($attrValues as $attrVal): ?>
                                        <?php $isSelected = (($defaultAttrs[$attrKey] ?? '') === $attrVal); ?>
                                        <button type="button"
                                            data-attr-pill
                                            data-attr-key="<?= e($attrKey) ?>"
                                            data-attr-val="<?= e($attrVal) ?>"
                                            class="px-4 py-2 rounded-lg border text-sm font-semibold cursor-pointer transition-colors <?= $isSelected ? 'bg-secondary text-white border-secondary' : 'bg-white text-dark border-border hover:border-secondary hover:text-secondary' ?>">
                                            <?= e($attrVal) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        <script>
                        (() => {
                            const sel = document.querySelector('[data-variant-selector]');
                            if (!sel) return;
                            const canonicalBtns = Array.from(sel.querySelectorAll('[data-variant-option]'));
                            const pills = Array.from(sel.querySelectorAll('[data-attr-pill]'));
                            const currentAttrs = <?= json_encode($defaultAttrs, JSON_UNESCAPED_UNICODE) ?> || {};

                            const syncPills = (attrs) => {
                                Object.keys(currentAttrs).forEach((k) => delete currentAttrs[k]);
                                Object.assign(currentAttrs, attrs || {});
                                pills.forEach((p) => {
                                    const active = (currentAttrs[p.dataset.attrKey] || '') === p.dataset.attrVal;
                                    p.classList.toggle('bg-secondary', active);
                                    p.classList.toggle('text-white', active);
                                    p.classList.toggle('border-secondary', active);
                                    p.classList.toggle('bg-white', !active);
                                    p.classList.toggle('text-dark', !active);
                                    p.classList.toggle('border-border', !active);
                                });
                            };

                            pills.forEach((pill) => {
                                pill.addEventListener('click', () => {
                                    const desired = Object.assign({}, currentAttrs, { [pill.dataset.attrKey]: pill.dataset.attrVal });
                                    let matched = canonicalBtns.find((btn) => {
                                        const attrs = JSON.parse(btn.dataset.variantAttrs || '{}');
                                        return Object.keys(desired).every((k) => attrs[k] === desired[k]);
                                    });
                                    if (!matched) {
                                        matched = canonicalBtns.find((btn) => {
                                            const attrs = JSON.parse(btn.dataset.variantAttrs || '{}');
                                            return attrs[pill.dataset.attrKey] === pill.dataset.attrVal;
                                        });
                                    }
                                    if (matched) {
                                        syncPills(JSON.parse(matched.dataset.variantAttrs || '{}'));
                                        matched.click();
                                    }
                                });
                            });

                            canonicalBtns.forEach((btn) => {
                                btn.addEventListener('click', () => {
                                    syncPills(JSON.parse(btn.dataset.variantAttrs || '{}'));
                                });
                            });
                        })();
                        </script>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="m-0 leading-relaxed">
                <?= e($product->shortDescription) ?>
            </div>

            <div class="flex flex-wrap items-center gap-4">
                <div class="inline-flex items-center border border-border rounded-lg bg-white overflow-hidden" data-detail-qty-wrap>
                    <button type="button" data-detail-minus class="w-9 h-10 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">−</button>
                    <input type="text" inputmode="numeric" value="1" data-detail-quantity aria-label="Số lượng"
                        class="w-12 h-10 text-center text-sm font-semibold text-dark border-0 border-x border-border outline-none">
                    <button type="button" data-detail-plus class="w-9 h-10 bg-transparent border-0 text-dark font-bold cursor-pointer hover:bg-surface">+</button>
                </div>
                <span class="text-xs text-paragraph" data-product-stock-display>
                    <?= $defaultStock > 0 ? 'Còn ' . (int) $defaultStock . ' sản phẩm' : 'Hết hàng' ?>
                </span>
            </div>

            <?php $isDefaultSoldOut = $defaultStock <= 0; ?>
            <div class="grid grid-cols-2 gap-3">
                <button type="button" class="btn btn-outline py-3 text-sm font-bold uppercase disabled:opacity-50 disabled:cursor-not-allowed"
                    data-cart-action="add"
                    data-original-text="Thêm vào giỏ"
                    data-product-group="<?= (int) $product->groupId ?>"
                    data-variant-group="<?= $defaultVariantGroupId !== null ? (int) $defaultVariantGroupId : '' ?>"
                    data-product-name="<?= e($product->name) ?>"
                    data-product-image="<?= e(seo_absolute_url($defaultVariant?->group->image ?? '') ?: $product->image) ?>"
                    data-product-stock="<?= (int) $defaultStock ?>"
                    <?= $isDefaultSoldOut ? 'disabled' : '' ?>><?= $isDefaultSoldOut ? 'Hết hàng' : 'Thêm vào giỏ' ?></button>
                <button type="button" class="btn btn-square py-3 text-sm font-bold uppercase disabled:opacity-50 disabled:cursor-not-allowed"
                    data-cart-action="buy"
                    data-original-text="Mua ngay"
                    data-checkout-url="<?= e(public_url('/thanh-toan')) ?>"
                    data-product-group="<?= (int) $product->groupId ?>"
                    data-variant-group="<?= $defaultVariantGroupId !== null ? (int) $defaultVariantGroupId : '' ?>"
                    data-product-name="<?= e($product->name) ?>"
                    data-product-image="<?= e(seo_absolute_url($defaultVariant?->group->image ?? '') ?: $product->image) ?>"
                    data-product-stock="<?= (int) $defaultStock ?>"
                    <?= $isDefaultSoldOut ? 'disabled' : '' ?>><?= $isDefaultSoldOut ? 'Hết hàng' : 'Mua ngay' ?></button>
            </div>

            <div class="pt-2">
                <h3 class="m-0 mb-4 text-xl font-bold text-dark">
                    <?= e($t('contact.consultation.title')) ?>
                </h3>

                <form action="<?= e(public_url('/tu-van-san-pham')) ?>" method="POST" class="flex flex-col gap-4">
                    <input type="hidden" name="product_id" value="<?= (int) $product->id ?>">

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <input type="text" name="fullname" autocomplete="name" placeholder="<?= e($t('contact.name.placeholder')) ?>" aria-label="<?= e($t('contact.name.label')) ?>"
                            autocomplete="name" required
                            class="w-full px-4 py-3 text-sm bg-white border border-gray-300 outline-none focus:border-secondary">

                        <input type="tel" name="phone" autocomplete="tel" placeholder="<?= e($t('contact.phone.placeholder')) ?>" aria-label="<?= e($t('contact.phone.label')) ?>"
                            autocomplete="tel" required
                            class="w-full px-4 py-3 text-sm bg-white border border-gray-300 outline-none focus:border-secondary">
                    </div>

                    <?php
                    $btn = [
                        'text' => $t('contact.consultation.submit'),
                        'variant' => 'btn-square',
                        'class' => 'w-full py-3.5 text-sm font-bold uppercase',
                        'type' => 'submit',
                    ];
                    require VIEWS_PATH . '/components/ui/button.php';
                    ?>
                </form>
            </div>
        </div>

        <?php
        $galleryItems = [];
        $seenUrls = [];
        foreach ($variants as $v) {
            $vImg = seo_absolute_url($v->group->image ?? '');
            if ($vImg !== '' && !isset($seenUrls[$vImg])) {
                $seenUrls[$vImg] = count($galleryItems);
                $galleryItems[] = [
                    'url' => $vImg,
                    'variantGroupId' => (int) $v->variantGroupId,
                    'label' => $v->getDisplayLabel(),
                ];
            }
        }
        foreach ($gallery as $gImg) {
            $gUrl = (string) $gImg;
            if ($gUrl !== '' && !isset($seenUrls[$gUrl])) {
                $seenUrls[$gUrl] = count($galleryItems);
                $galleryItems[] = [
                    'url' => $gUrl,
                    'variantGroupId' => 0,
                    'label' => '',
                ];
            }
        }
        $initialMainImg = seo_absolute_url($defaultVariant?->group->image ?? '') ?: ($galleryItems[0]['url'] ?? $product->image);
        ?>
        <div class="lg:col-span-6" data-product-gallery>
            <div class="relative w-full aspect-4/5 max-h-[560px] bg-surface overflow-hidden rounded-xl group">
                <?php if ($initialMainImg !== ''): ?>
                    <img data-gallery-main data-product-main-image src="<?= e($initialMainImg) ?>"
                        alt="<?= e($product->name) ?>"
                        class="w-full h-full object-cover block transition-opacity duration-200" width="500" height="560" fetchpriority="high"
                        decoding="async">
                <?php endif; ?>

                <?php if (count($galleryItems) > 1): ?>
                    <div class="absolute top-6 right-5 z-10 flex flex-col gap-3 max-h-[460px] overflow-y-auto py-1">
                        <?php foreach ($galleryItems as $idx => $gItem): ?>
                            <?php $isInitial = $gItem['url'] === $initialMainImg; ?>
                            <button type="button"
                                data-gallery-thumb="<?= e($gItem['url']) ?>"
                                data-gallery-index="<?= (int) $idx ?>"
                                <?php if ($gItem['variantGroupId'] > 0): ?>data-thumb-variant-id="<?= (int) $gItem['variantGroupId'] ?>"<?php endif; ?>
                                title="<?= e($gItem['label'] ?: $t('product.gallery.view_image', ['number' => $idx + 1])) ?>"
                                aria-label="<?= e($gItem['label'] ?: $t('product.gallery.view_image', ['number' => $idx + 1])) ?>"
                                class="w-12 h-12 rounded-full overflow-hidden bg-white p-0.5 cursor-pointer border shrink-0 <?= $isInitial ? 'border-secondary ring-2 ring-secondary' : 'border-gray-300 opacity-80 hover:opacity-100' ?> transition">
                                <img src="<?= e($gItem['url']) ?>" alt=""
                                    class="w-full h-full object-cover rounded-full block" width="48" height="48" loading="lazy"
                                    aria-hidden="true">
                            </button>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <script>
        (() => {
            const gallery = document.querySelector('[data-product-gallery]');
            if (!gallery) return;
            const mainImg = gallery.querySelector('[data-gallery-main]');
            const thumbs = Array.from(gallery.querySelectorAll('[data-gallery-thumb]'));
            if (!mainImg || thumbs.length === 0) return;

            let currentIndex = Math.max(0, thumbs.findIndex((t) => t.dataset.galleryThumb === mainImg.getAttribute('src')));
            let syncingFromVariant = false;

            const setActiveThumb = (idx, syncVariant = true) => {
                if (idx < 0) idx = thumbs.length - 1;
                if (idx >= thumbs.length) idx = 0;
                currentIndex = idx;
                const thumb = thumbs[idx];
                const url = thumb.dataset.galleryThumb || '';
                if (url && mainImg.getAttribute('src') !== url) {
                    mainImg.style.opacity = '0.4';
                    mainImg.src = url;
                    window.setTimeout(() => { mainImg.style.opacity = '1'; }, 120);
                }
                thumbs.forEach((t, i) => {
                    const active = i === idx;
                    t.classList.toggle('border-secondary', active);
                    t.classList.toggle('ring-2', active);
                    t.classList.toggle('ring-secondary', active);
                    t.classList.toggle('border-gray-300', !active);
                    t.classList.toggle('opacity-80', !active);
                });
                if (syncVariant && !syncingFromVariant && thumb.dataset.thumbVariantId) {
                    const vBtn = document.querySelector(`[data-variant-option][data-variant-group-id="${thumb.dataset.thumbVariantId}"]`);
                    if (vBtn && vBtn.getAttribute('aria-pressed') !== 'true') {
                        vBtn.click();
                    }
                }
            };

            thumbs.forEach((thumb, idx) => {
                thumb.addEventListener('click', () => setActiveThumb(idx, true));
            });

            document.querySelectorAll('[data-variant-option]').forEach((vBtn) => {
                vBtn.addEventListener('click', () => {
                    const vgId = vBtn.dataset.variantGroupId || '';
                    if (!vgId) return;
                    const matchIdx = thumbs.findIndex((t) => t.dataset.thumbVariantId === vgId);
                    if (matchIdx >= 0) {
                        syncingFromVariant = true;
                        setActiveThumb(matchIdx, false);
                        syncingFromVariant = false;
                    }
                });
            });
        })();
        </script>
    </div>

    <!-- Mô tả sản phẩm (trái) + Tin tức mới nhất (phải) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 items-start gap-8 lg:gap-12 pt-10 lg:pt-14">
        <div class="lg:col-span-8">
            <?php require __DIR__ . '/product/product_description.php'; ?>
        </div>

        <div class="lg:col-span-4">
            <?php require __DIR__ . '/product/latest_news_sidebar.php'; ?>
        </div>
    </div>

    <?php if (($reviewsSummary = $product->getReviewSummary()) !== null):
        $reviews = $product->reviews;
        $reviewsTitle = $t('product.reviews');
        $reviewsSingleRow = false;
        require VIEWS_PATH . '/components/sections/reviews_section.php';
    endif; ?>

    <!-- Sản phẩm liên quan -->
    <div class="pt-12 lg:pt-16">
        <h3 class="mb-8 text-2xl font-bold text-secondary"><?= e($t('product.related')) ?></h3>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php foreach ($relatedProducts as $product): ?>
                <?php require VIEWS_PATH . '/components/cards/product_card.php'; ?>
            <?php endforeach; ?>
        </div>
    </div>
</section>

