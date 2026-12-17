<?php

/** @var Product|null $product */
/** @var Category[] $categoryTree */
$isEdit = $product !== null;
$translationBaseUrl = APP_URL . '/admin/products';
$sharedProduct = ($product ?? $translationSource)?->group;
$action = $isEdit ? APP_URL . '/admin/products/update/' . (int) $product->id : APP_URL . '/admin/products/store';
$tagOptions = require CONFIG_PATH . '/product_tags.php';
?>
<?php if ($isEdit): ?>
        <div class="mb-3">
            <a href="<?= e(APP_URL . '/admin/reviews?product_id=' . $product->id) ?>" class="admin-btn-ghost"><?= e($t('product.reviews')) ?></a>
        </div>
<?php endif; ?>
<div class="w-full admin-card p-6">
    <form action="<?= e($action) ?>" method="POST" enctype="multipart/form-data" class="flex flex-col gap-4"
        data-slug-check="<?= e(APP_URL . '/admin/products/check-slug') ?>"
        data-slug-source="name"
        data-slug-entity-id="<?= e($product?->id ?? '') ?>">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <?php require VIEWS_PATH . '/admin/_components/translation_fields.php'; ?>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label" for="product-name"><?= e($t('admin.product_name_required')) ?></label>
                <input type="text" id="product-name" name="name" required maxlength="255" value="<?= e($isEdit ? $product->name : '') ?>" class="admin-input">
            </div>

            <div>
                <label class="admin-label" for="product-slug">Slug</label>
                <input type="text" id="product-slug" name="slug" maxlength="255"
                    value="<?= e($isEdit ? $product->slug : '') ?>" class="admin-input"
                    aria-describedby="product-slug-message">
                <p id="product-slug-message" class="admin-field-error" data-slug-message aria-live="polite" hidden></p>
            </div>
        </div>

        <div>
            <div data-category-picker>
                <div class="flex items-center justify-between gap-2 mb-1">
                    <label class="admin-label mb-0"><?= e($t('admin.category')) ?> <span class="text-xs font-normal text-paragraph">(chọn nhiều)</span></label>
                    <span data-category-count class="text-xs font-semibold text-secondary"></span>
                </div>
                <input type="hidden" name="category_ids[]" value="">
                <?php
                $selectedCategoryIds = $product?->categoryIds ?? [];
                $selectedCategoryGroupIds = $sharedProduct?->categoryGroupIds ?? [];
                $fixedLang = isset($translationEntity) && $translationEntity !== null ? $translationEntity->languageCode : null;
                ?>
                <div class="rounded-lg border border-border bg-white overflow-hidden">
                    <div class="p-2 border-b border-border bg-surface">
                        <input type="search"
                            data-category-search
                            placeholder="Tìm danh mục..."
                            aria-label="Tìm danh mục"
                            class="admin-input py-1.5 text-xs">
                    </div>
                    <div data-category-checkbox-list class="max-h-40 overflow-y-auto p-2 flex flex-col gap-1">
                        <?php foreach (BaseTreeEntity::walkTree($categoryTree) as ['node' => $option, 'depth' => $depth]): ?>
                            <?php if ($fixedLang !== null && $option->languageCode !== $fixedLang) continue; ?>
                            <?php $checked = in_array($option->groupId, $selectedCategoryGroupIds, true) || in_array($option->id, $selectedCategoryIds, true); ?>
                            <label data-option-lang="<?= e($option->languageCode) ?>"
                                data-option-label="<?= e($option->name) ?>"
                                class="flex items-center gap-2 text-sm text-dark cursor-pointer hover:bg-surface rounded px-1.5 py-1">
                                <input type="checkbox"
                                    name="category_ids[]"
                                    value="<?= (int) $option->id ?>"
                                    <?= $checked ? 'checked' : '' ?>
                                    class="w-4 h-4 accent-secondary shrink-0">
                                <span class="truncate"><?= e(str_repeat('— ', $depth) . $option->name) ?></span>
                            </label>
                        <?php endforeach; ?>
                        <p data-category-empty class="hidden m-0 px-1.5 py-2 text-xs text-paragraph">Không tìm thấy danh mục phù hợp.</p>
                    </div>
                </div>
            </div>
        </div>

        <?php
        $formLang = $product?->languageCode ?? strtolower(trim((string) ($_GET['lang'] ?? RequestLanguage::DEFAULT)));
        $currency = Currency::forLanguage($formLang);
        ?>

        <div class="rounded-xl border border-border bg-bg-soft/30 p-4 flex flex-col gap-3">
            <div>
                <span class="admin-label mb-0">Giá &amp; giảm giá mặc định (nhóm sản phẩm)</span>
                <p class="m-0 text-xs text-paragraph">Áp dụng cho mọi biến thể để trống giá / % giảm. Nếu biến thể nhập giá trị riêng thì sẽ ghi đè giá mặc định này.</p>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-dark mb-1" for="product-default-price">Giá gốc mặc định (VNĐ)</label>
                    <input id="product-default-price" type="text" inputmode="numeric"
                        name="default_price"
                        data-currency-input
                        data-currency-lang="vi"
                        value="<?= e(($sharedProduct?->defaultPrice ?? 0) > 0 ? CurrencyConverter::formatVndInput($sharedProduct->defaultPrice) : '') ?>"
                        placeholder="VD: 350.000" class="admin-input text-sm py-2">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-dark mb-1" for="product-default-discount">Giảm giá mặc định (%)</label>
                    <input id="product-default-discount" type="number" min="0" max="100" step="1"
                        name="default_discount_percent"
                        value="<?= (int) ($sharedProduct?->defaultDiscountPercent ?? 0) ?>"
                        placeholder="0" class="admin-input text-sm py-2">
                </div>
            </div>
        </div>

        <a href="<?= e(APP_URL) ?>/admin/products/attributes"><?= e($t('attributes.manage')) ?></a>
        <div data-variants-editor class="rounded-xl border border-border bg-surface/40 p-4 flex flex-col gap-3">
            <div class="flex items-center justify-between gap-2">
                <div>
                    <span class="admin-label mb-0">Biến thể sản phẩm (SKU, giá gốc VNĐ, tồn kho &amp; thuộc tính)</span>
                    <p class="m-0 text-xs text-paragraph"><?= e($t('attributes.hint')) ?></p>
                </div>
                <button type="button" data-variant-add class="admin-btn-ghost text-xs px-3 py-1.5">+ Thêm biến thể</button>
            </div>
            <?php
            $attrOrderLocale = $product?->languageCode ?? $selectedLang ?? RequestLanguage::DEFAULT;
            $savedKeyOrder = $product?->group->attributeKeyOrder ?? [];
            $keyOrderMap = [];
            foreach (($attributeCatalog ?? []) as $gid => $entry) {
                $items = $entry['items'] ?? [];
                $pair = $items[$attrOrderLocale] ?? $items['vi'] ?? (reset($items) ?: ['key' => '', 'value' => '']);
                $label = trim((string) ($pair['key'] ?? '')) ?: 'Khác';
                $code = trim((string) ($entry['key_code'] ?? '')) ?: AttributeRepository::keyCodeFromText($label);
                if ($code !== '' && !isset($keyOrderMap[$code])) {
                    $keyOrderMap[$code] = $label;
                }
            }
            $orderedKeyCodes = [];
            foreach ($savedKeyOrder as $code) {
                if (isset($keyOrderMap[$code])) {
                    $orderedKeyCodes[] = $code;
                }
            }
            $remainingKeys = array_diff_key($keyOrderMap, array_flip($orderedKeyCodes));
            asort($remainingKeys, SORT_NATURAL | SORT_FLAG_CASE);
            foreach (array_keys($remainingKeys) as $code) {
                $orderedKeyCodes[] = $code;
            }
            ?>
            <?php if ($orderedKeyCodes !== []): ?>
                <div class="hidden" data-attr-key-order-inputs>
                    <?php foreach ($orderedKeyCodes as $code): ?>
                        <input type="hidden" name="attribute_key_order[]" value="<?= e($code) ?>">
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php $savedValOrder = $product?->group->attributeValueOrder ?? []; ?>
            <div class="hidden" data-attr-val-order-inputs>
                <?php foreach ($savedValOrder as $valId): ?>
                    <input type="hidden" name="attribute_value_order[]" value="<?= (int) $valId ?>">
                <?php endforeach; ?>
            </div>
            <input type="hidden" name="variants[__keep__]" value="">
            <div data-variant-rows class="flex flex-col gap-3">
                <?php
                $variantGroups = $variantGroups ?? [];
                $variantsByGroup = $variantsByGroup ?? [];
                foreach ($variantGroups as $idx => $vg):
                    $v = $variantsByGroup[$vg->id] ?? null;
                ?>
                    <div id="variant-<?= (int) $vg->id ?>" data-variant-row data-variant-index="<?= $idx ?>" class="bg-white p-3 rounded-lg border border-border flex flex-col gap-2.5">
                        <input type="hidden" name="variants[<?= $idx ?>][group_id]" value="<?= (int) $vg->id ?>">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                            <div class="md:col-span-3">
                                <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">SKU (nhóm)</label>
                                <input type="text" name="variants[<?= $idx ?>][sku]" maxlength="100"
                                    value="<?= e($vg->sku) ?>" placeholder="SKU biến thể" class="admin-input text-xs py-1.5">
                            </div>
                            <div class="md:col-span-4">
                                <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">Giá riêng (VNĐ)</label>
                                <input type="text" inputmode="numeric"
                                    name="variants[<?= $idx ?>][price]"
                                    data-currency-input
                                    data-currency-lang="vi"
                                    value="<?= e($vg->ownPrice !== null && $vg->ownPrice > 0 ? CurrencyConverter::formatVndInput($vg->ownPrice) : '') ?>"
                                    placeholder="Để trống = theo nhóm" class="admin-input text-xs py-1.5">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">Giảm riêng (%)</label>
                                <input type="number" min="0" max="100" step="1" name="variants[<?= $idx ?>][discount_percent]"
                                    value="<?= $vg->ownDiscountPercent !== null ? (int) $vg->ownDiscountPercent : '' ?>" placeholder="Theo nhóm" class="admin-input text-xs py-1.5">
                            </div>
                            <div class="md:col-span-2">
                                <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">Tồn kho (nhóm)</label>
                                <input type="number" min="0" step="1" name="variants[<?= $idx ?>][stock_quantity]"
                                    value="<?= (int) $vg->stockQuantity ?>" placeholder="Tồn kho" class="admin-input text-xs py-1.5">
                            </div>
                            <div class="md:col-span-1 text-right">
                                <button type="button" data-variant-remove aria-label="X?a bi?n th?" title="Xóa biến thể"
                                    class="admin-btn-danger text-xs px-2.5 py-1.5">×</button>
                            </div>
                        </div>
                        <?php $rowIndex = $idx; require __DIR__.'/variant_attributes.php'; ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <template data-variant-row-template>
                <div data-variant-row data-variant-index="__INDEX__" class="bg-white p-3 rounded-lg border border-border flex flex-col gap-2.5">
                    <input type="hidden" name="variants[__INDEX__][group_id]" value="">
                    <div class="grid grid-cols-1 md:grid-cols-12 gap-2 items-end">
                        <div class="md:col-span-3">
                            <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">SKU (nhóm)</label>
                            <input type="text" name="variants[__INDEX__][sku]" maxlength="100" placeholder="SKU biến thể" class="admin-input text-xs py-1.5">
                        </div>
                        <div class="md:col-span-4">
                            <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">Giá riêng (VNĐ)</label>
                            <input type="text" inputmode="numeric"
                                name="variants[__INDEX__][price]"
                                data-currency-input
                                data-currency-lang="vi"
                                placeholder="Để trống = theo nhóm" class="admin-input text-xs py-1.5">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">Giảm riêng (%)</label>
                            <input type="number" min="0" max="100" step="1" name="variants[__INDEX__][discount_percent]" value="" placeholder="Theo nhóm" class="admin-input text-xs py-1.5">
                        </div>
                        <div class="md:col-span-2">
                            <label class="block text-[11px] font-semibold uppercase text-paragraph mb-1">Tồn kho (nhóm)</label>
                            <input type="number" min="0" step="1" name="variants[__INDEX__][stock_quantity]" value="0" placeholder="Tồn kho" class="admin-input text-xs py-1.5">
                        </div>
                        <div class="md:col-span-1 text-right">
                            <button type="button" data-variant-remove aria-label="X?a bi?n th?" title="Xóa biến thể"
                                class="admin-btn-danger text-xs px-2.5 py-1.5">×</button>
                        </div>
                    </div>
                    <?php $rowIndex = '__INDEX__'; $vg = null; $v = null; require __DIR__.'/variant_attributes.php'; ?>
                </div>
            </template>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            <input type="hidden" name="is_active" value="0">
            <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                <input type="checkbox" name="is_active" value="1" <?= ($sharedProduct?->isActive ?? true) ? 'checked' : '' ?>>
                Hiển thị nhóm sản phẩm trên website
            </label>
        </div>

        <div class="flex flex-wrap items-center gap-6">
            <?php foreach ($tagOptions as $code => $option): ?>
                    <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
                        <input type="checkbox" name="tags[]" value="<?= e($code) ?>" <?= in_array($code, $sharedProduct?->badges ?? [], true) ? 'checked' : '' ?>>
                        <?= e($t($option['label'])) ?>
                    </label>
            <?php endforeach; ?>
        </div>

        <div>
            <label class="admin-label" for="product-short_description"><?= e($t('common.description')) ?></label>
            <textarea id="product-short_description" name="short_description" rows="3" class="admin-input"><?= e($isEdit ? $product->shortDescription : '') ?></textarea>
            <p class="text-xs text-secondary mt-1"><?= e($t('admin.description_hint')) ?></p>
        </div>

        <div>
            <label class="admin-label" for="product-description"><?= e($t('admin.detailed_description')) ?></label>
            <textarea id="product-description" name="description" rows="10" data-rich-text class="admin-input"><?= e($isEdit ? $product->description : '') ?></textarea>
        </div>

        <?php

        $pickerLabel = $t('admin.cover_image');
        $pickerFileName = 'image_file';
        $pickerHiddenName = 'image';
        $pickerValue = $sharedProduct?->image ?? '';
        require VIEWS_PATH . '/admin/_components/image_picker.php';
        ?>

        <?php $galleryItems = $sharedProduct?->gallery ?? []; ?>
        <div data-gallery-picker>
            <label class="admin-label">Thư viện ảnh</label>
            <input type="hidden" name="gallery_text" data-gallery-hidden value="<?= e(implode("\n", $galleryItems)) ?>">

            <div class="p-4 rounded-xl border border-border bg-surface/40 flex flex-col gap-3">
                <div data-gallery-grid class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-5 gap-3">
                    <?php foreach ($galleryItems as $imgUrl): ?>
                        <div data-gallery-item="<?= e($imgUrl) ?>" class="relative aspect-square rounded-lg border border-border bg-white overflow-hidden group">
                            <img src="<?= e($imgUrl) ?>" alt="" class="w-full h-full object-cover block">
                            <button type="button" data-gallery-remove title="Xóa ảnh khỏi thư viện"
                                class="absolute top-1.5 right-1.5 w-6 h-6 rounded-full bg-red-600 text-white text-xs font-bold border-0 cursor-pointer flex items-center justify-center shadow hover:bg-red-700">
                                ×
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    <label class="admin-btn-ghost text-xs px-3 py-1.5">
                        + Chọn thêm ảnh từ máy tính
                        <input type="file"
                            name="gallery_files[]"
                            accept="<?= e(implode(',', array_unique(UPLOAD_IMAGE_TYPES))) ?>"
                            multiple
                            data-gallery-input
                            class="hidden">
                    </label>
                    <span class="text-xs text-paragraph">Chọn nhiều ảnh cùng lúc. Bấm × trên ảnh để gỡ khỏi thư viện.</span>
                </div>
            </div>
        </div>

        <?php

        $submitLabel = $isEdit ? $t('admin.update') : $t('admin.save_product');
        $cancelUrl = APP_URL . '/admin/products';
        require VIEWS_PATH . '/admin/_components/form_actions.php';
        ?>
    </form>
</div>
<?php

if ($isEdit):
    $schemaAction = APP_URL . '/admin/seo-schema/entity/product/' . $product->id;
    $metadataAction = APP_URL . '/admin/seo-schema/entity/product/' . $product->id . '/metadata';
    $schemaSectionId = 'product-json-ld';
    require VIEWS_PATH . '/admin/_components/seo.php';
endif; ?>
