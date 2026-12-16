<?php
$promo = $promotion ?? [];
$cp = $coupon ?? [];
$v = $voucher ?? [];
$vConfig = $v['config_decoded'] ?? [];
$selectedType = (string) ($v['type'] ?? array_key_first($voucherTypes ?? ['percentage' => []]));

// Extract saved conditions for form prefill
$condByType = [];
foreach (($conditions ?? []) as $c) {
    $condByType[$c['type']] = $c['config_decoded'] ?? [];
}
$minOrderAmount = (int) ($condByType['min_order_amount']['min_amount'] ?? 0);
$minQuantity = (int) ($condByType['quantity']['min_quantity'] ?? 0);
$customerLimit = (int) ($condByType['usage_limit']['max_per_customer'] ?? 0);
$selectedCategories = array_map('intval', (array) ($condByType['category']['category_group_ids'] ?? ($vConfig['category_group_ids'] ?? [])));
$selectedProducts = array_map('intval', (array) ($condByType['product']['product_group_ids'] ?? ($vConfig['product_group_ids'] ?? [])));
$scopeTabs = ['category' => 'Danh mục', 'product_group' => 'Sản phẩm'];
$selectedScopes = ['category' => $selectedCategories, 'product_group' => $selectedProducts];
?>
<div class="mb-4">
    <a href="<?= e(APP_URL . '/admin/vouchers') ?>" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">← Quay lại danh sách</a>
</div>

<div class="admin-card p-6 max-w-3xl">
    <form method="POST" action="<?= e(APP_URL . '/admin/vouchers') ?>" class="flex flex-col gap-5">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id" value="<?= (int) ($promo['id'] ?? 0) ?>">

        <div class="pb-2 border-b border-border">
            <h2 class="m-0 text-sm font-bold uppercase tracking-wide text-secondary">1. Thông tin cơ bản</h2>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label" for="promo-code">Mã giảm giá *</label>
                <input id="promo-code" required name="code" value="<?= e($cp['code'] ?? '') ?>"
                    placeholder="VD: SALE20, FREESHIP" class="admin-input uppercase font-mono">
            </div>
            <div>
                <label class="admin-label" for="promo-name">Tên chương trình *</label>
                <input id="promo-name" required name="name" value="<?= e($promo['name'] ?? '') ?>"
                    placeholder="VD: Giảm 20% cho đơn từ 500k" class="admin-input">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label" for="promo-type">Hình thức khuyến mãi *</label>
                <select id="promo-type" name="voucher_type" class="admin-input">
                    <?php foreach (($voucherTypes ?? []) as $typeKey => $spec): ?>
                        <option value="<?= e($typeKey) ?>" <?= $selectedType === $typeKey ? 'selected' : '' ?>>
                            <?= e($spec['label'] ?? $typeKey) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="admin-label" for="promo-status">Trạng thái</label>
                <select id="promo-status" name="status" class="admin-input">
                    <?php foreach (['active' => 'Đang chạy', 'draft' => 'Lưu nháp', 'paused' => 'Tạm dừng', 'expired' => 'Đã kết thúc'] as $stKey => $stLabel): ?>
                        <option value="<?= e($stKey) ?>" <?= ($promo['status'] ?? 'active') === $stKey ? 'selected' : '' ?>><?= e($stLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div class="pt-2 pb-1 border-b border-border">
            <h2 class="m-0 text-sm font-bold uppercase tracking-wide text-secondary">2. Thiết lập mức ưu đãi</h2>
        </div>

        <!-- Dynamic Voucher Strategy Config Fields (driven by config/promotion_types.php) -->
        <div class="rounded-xl border border-border bg-bg-soft/40 p-4 flex flex-col gap-3">
            <?php foreach (($voucherTypes ?? []) as $typeKey => $spec): ?>
                <?php $isCurrent = $selectedType === $typeKey; ?>
                <div data-voucher-fields="<?= e($typeKey) ?>" data-supports-max="<?= !empty($spec['supports_max_discount']) ? '1' : '0' ?>"
                    class="flex flex-col gap-3 <?= $isCurrent ? '' : 'hidden' ?>">
                    <?php if (!empty($spec['description'])): ?>
                        <p class="m-0 text-xs text-paragraph"><?= e($spec['description']) ?></p>
                    <?php endif; ?>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <?php foreach (($spec['fields'] ?? []) as $field): ?>
                            <?php
                                $fName = (string) $field['name'];
                                $fVal = $isCurrent && array_key_exists($fName, $vConfig) ? $vConfig[$fName] : ($field['default'] ?? '');
                                $inputId = 'vc-' . $typeKey . '-' . $fName;
                            ?>
                            <div>
                                <label class="admin-label" for="<?= e($inputId) ?>"><?= e($field['label']) ?></label>
                                <?php if (($field['input_type'] ?? 'number') === 'select'): ?>
                                    <select id="<?= e($inputId) ?>" name="voucher_config[<?= e($typeKey) ?>][<?= e($fName) ?>]" class="admin-input" <?= $isCurrent ? '' : 'disabled' ?>>
                                        <?php foreach (($field['options'] ?? []) as $optVal => $optLabel): ?>
                                            <option value="<?= e($optVal) ?>" <?= (string) $fVal === (string) $optVal ? 'selected' : '' ?>><?= e($optLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                <?php elseif (($field['input_type'] ?? '') === 'product_select'): ?>
                                    <?php
                                        $pgImages = $scopeOptions['product_group_images'] ?? [];
                                        $selectedPgInt = (int) $fVal;
                                        $selectedPgLabel = ($selectedPgInt > 0 && isset($scopeOptions['product_group'][$selectedPgInt]))
                                            ? (string) $scopeOptions['product_group'][$selectedPgInt]
                                            : '';
                                        $defaultPlaceholder = (string) ($field['placeholder'] ?? 'Tự động chọn');
                                    ?>
                                    <div class="relative" data-product-combobox>
                                        <input type="hidden" name="voucher_config[<?= e($typeKey) ?>][<?= e($fName) ?>]"
                                            value="<?= $selectedPgInt ?>" data-pcombo-value <?= $isCurrent ? '' : 'disabled' ?>>
                                        <div class="relative">
                                            <input
                                                id="<?= e($inputId) ?>"
                                                type="text"
                                                autocomplete="off"
                                                value="<?= e($selectedPgLabel) ?>"
                                                placeholder="<?= e($defaultPlaceholder) ?>"
                                                data-pcombo-search
                                                <?= $isCurrent ? '' : 'disabled' ?>
                                                style="padding-right:52px;"
                                                class="admin-input"
                                            >
                                            <button type="button" data-pcombo-clear
                                                style="position:absolute;right:28px;top:50%;transform:translateY(-50%);"
                                                class="<?= $selectedPgInt === 0 ? 'hidden' : '' ?> text-paragraph hover:text-dark px-1.5 py-0.5 text-sm leading-none bg-transparent border-0 cursor-pointer"
                                                title="Bỏ chọn">&times;</button>
                                            <button type="button" data-pcombo-toggle
                                                style="position:absolute;right:8px;top:50%;transform:translateY(-50%);"
                                                class="text-paragraph hover:text-dark p-1 bg-transparent border-0 cursor-pointer"
                                                aria-label="Mở danh sách">▾</button>
                                        </div>
                                        <div data-pcombo-dropdown
                                            style="position:absolute;left:0;right:0;top:100%;margin-top:4px;z-index:60;"
                                            class="hidden bg-white border border-border rounded-xl shadow-xl max-h-60 overflow-y-auto py-1">
                                            <button type="button" data-pcombo-option data-opt-id="0" data-opt-name=""
                                                class="w-full text-left px-3 py-2 text-xs flex items-center gap-2.5 hover:bg-bg-soft border-0 bg-transparent cursor-pointer <?= $selectedPgInt === 0 ? 'bg-bg-soft font-semibold text-secondary' : 'text-paragraph' ?>">
                                                <span class="truncate"><?= e($defaultPlaceholder) ?></span>
                                            </button>
                                            <?php foreach (($scopeOptions['product_group'] ?? []) as $pgId => $pgLabel): ?>
                                                <?php $thumb = (string) ($pgImages[(int) $pgId] ?? ''); ?>
                                                <button type="button" data-pcombo-option data-opt-id="<?= (int) $pgId ?>" data-opt-name="<?= e($pgLabel) ?>"
                                                    class="w-full text-left px-3 py-2 text-xs flex items-center gap-2.5 hover:bg-bg-soft border-0 bg-transparent cursor-pointer <?= $selectedPgInt === (int) $pgId ? 'bg-bg-soft font-semibold text-secondary' : 'text-dark' ?>">
                                                    <?php if ($thumb !== ''): ?>
                                                        <img src="<?= e($thumb) ?>" alt="" class="w-8 h-8 rounded-lg object-cover border border-border shrink-0" loading="lazy">
                                                    <?php else: ?>
                                                        <span class="w-8 h-8 rounded-lg bg-surface border border-border shrink-0 inline-flex items-center justify-center text-[10px] text-paragraph">SP</span>
                                                    <?php endif; ?>
                                                    <span class="truncate"><?= e($pgLabel) ?></span>
                                                </button>
                                            <?php endforeach; ?>
                                            <div data-pcombo-empty class="hidden px-3 py-3 text-xs text-paragraph text-center">Không tìm thấy sản phẩm.</div>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <input
                                        id="<?= e($inputId) ?>"
                                        type="<?= e($field['input_type'] ?? 'number') ?>"
                                        name="voucher_config[<?= e($typeKey) ?>][<?= e($fName) ?>]"
                                        value="<?= e((string) $fVal) ?>"
                                        <?php if (isset($field['min'])): ?>min="<?= e((string) $field['min']) ?>"<?php endif; ?>
                                        <?php if (isset($field['max'])): ?>max="<?= e((string) $field['max']) ?>"<?php endif; ?>
                                        <?php if (isset($field['step'])): ?>step="<?= e((string) $field['step']) ?>"<?php endif; ?>
                                        <?php if (!empty($field['placeholder'])): ?>placeholder="<?= e($field['placeholder']) ?>"<?php endif; ?>
                                        <?php if (!empty($field['required'])): ?>required<?php endif; ?>
                                        <?= $isCurrent ? '' : 'disabled' ?>
                                        class="admin-input"
                                    >
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <div id="promo-max-discount-wrap" class="max-w-xs">
                <label class="admin-label" for="promo-max-discount">Giảm tối đa (VNĐ)</label>
                <input id="promo-max-discount" type="number" min="0" step="1" name="max_discount_amount"
                    value="<?= e((string) ($v['max_discount_amount'] ?? '')) ?>" placeholder="Không giới hạn" class="admin-input">
            </div>
        </div>

        <div class="pt-2 pb-1 border-b border-border">
            <h2 class="m-0 text-sm font-bold uppercase tracking-wide text-secondary">3. Điều kiện &amp; Thời gian áp dụng</h2>
        </div>

        <!-- Conditions -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label" for="promo-min-order">Giá trị đơn tối thiểu (VNĐ)</label>
                <input id="promo-min-order" type="number" min="0" step="1" name="min_order_amount"
                    value="<?= $minOrderAmount > 0 ? $minOrderAmount : '' ?>" placeholder="0 (không yêu cầu)" class="admin-input">
            </div>
            <div>
                <label class="admin-label" for="promo-min-qty">Số lượng mua tối thiểu</label>
                <input id="promo-min-qty" type="number" min="0" step="1" name="min_quantity"
                    value="<?= $minQuantity > 0 ? $minQuantity : '' ?>" placeholder="Không yêu cầu" class="admin-input">
            </div>
        </div>

        <?php $condOp = ($promo['condition_operator'] ?? 'AND') === 'OR' ? 'OR' : 'AND'; ?>
        <div class="flex flex-col gap-2">
            <span class="admin-label mb-0">Khi đặt từ 2 điều kiện trở lên</span>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <label class="flex items-start gap-2.5 px-3.5 py-2.5 rounded-lg border bg-white cursor-pointer transition hover:border-secondary/60 <?= $condOp === 'AND' ? 'border-secondary ring-1 ring-secondary/20' : 'border-border' ?>">
                    <input type="radio" name="condition_operator" value="AND" <?= $condOp === 'AND' ? 'checked' : '' ?> class="w-4 h-4 accent-secondary shrink-0 mt-0.5">
                    <span class="flex flex-col">
                        <span class="text-sm font-semibold text-dark">Phải đạt TẤT CẢ điều kiện</span>
                        <span class="text-xs text-paragraph">VD: Vừa đủ đơn tối thiểu VÀ đủ số lượng mua</span>
                    </span>
                </label>
                <label class="flex items-start gap-2.5 px-3.5 py-2.5 rounded-lg border bg-white cursor-pointer transition hover:border-secondary/60 <?= $condOp === 'OR' ? 'border-secondary ring-1 ring-secondary/20' : 'border-border' ?>">
                    <input type="radio" name="condition_operator" value="OR" <?= $condOp === 'OR' ? 'checked' : '' ?> class="w-4 h-4 accent-secondary shrink-0 mt-0.5">
                    <span class="flex flex-col">
                        <span class="text-sm font-semibold text-dark">Chỉ cần đạt 1 điều kiện</span>
                        <span class="text-xs text-paragraph">VD: Đủ đơn tối thiểu HOẶC đủ số lượng mua</span>
                    </span>
                </label>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label" for="promo-max-uses">Tổng lượt dùng tối đa</label>
                <input id="promo-max-uses" type="number" min="1" step="1" name="max_uses"
                    value="<?= e((string) ($cp['max_uses'] ?? '')) ?>" placeholder="Không giới hạn" class="admin-input">
            </div>
            <div>
                <label class="admin-label" for="promo-cust-limit">Mỗi khách dùng tối đa</label>
                <input id="promo-cust-limit" type="number" min="0" step="1" name="customer_limit"
                    value="<?= $customerLimit > 0 ? $customerLimit : '' ?>" placeholder="Không giới hạn" class="admin-input">
            </div>
        </div>

        <!-- Scopes (Category / Product Group) -->
        <div class="rounded-xl border border-border bg-bg-soft/40 p-4 flex flex-col gap-3" id="voucher-targets">
            <div class="flex flex-col gap-0.5">
                <span class="admin-label mb-0">Áp dụng cho sản phẩm nào?</span>
                <p class="m-0 text-xs text-paragraph">Để trống nếu muốn áp dụng cho toàn bộ cửa hàng.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 border-b border-border pb-2" role="tablist">
                <?php $firstTab = true; foreach ($scopeTabs as $key => $title): ?>
                    <?php $cnt = count($selectedScopes[$key] ?? []); ?>
                    <button type="button" role="tab" data-scope-tab="<?= e($key) ?>"
                        class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg text-xs font-semibold transition cursor-pointer border <?= $firstTab ? 'bg-secondary text-white border-secondary' : 'bg-white text-dark border-border hover:border-secondary/50' ?>">
                        <span><?= e($title) ?></span>
                        <span data-scope-count="<?= e($key) ?>" class="px-1.5 py-0.5 rounded-full text-[11px] leading-none <?= $firstTab ? 'bg-white/20 text-white' : 'bg-bg-soft text-secondary' ?> <?= $cnt === 0 ? 'hidden' : '' ?>"><?= $cnt ?></span>
                    </button>
                <?php $firstTab = false; endforeach; ?>
            </div>
            <?php $firstPanel = true; foreach ($scopeTabs as $key => $title): ?>
                <div data-scope-panel="<?= e($key) ?>" class="flex flex-col gap-2 <?= $firstPanel ? '' : 'hidden' ?>">
                    <div class="flex items-center gap-2">
                        <input type="search" class="admin-input flex-1" data-target-search="<?= e($key) ?>" placeholder="Tìm <?= e(mb_strtolower($title)) ?>...">
                        <button type="button" data-scope-clear="<?= e($key) ?>" class="admin-btn-ghost text-xs px-3 py-2 shrink-0">Bỏ chọn</button>
                    </div>
                    <div class="max-h-52 overflow-y-auto rounded-lg border border-border bg-white divide-y divide-border/60" data-scope-list="<?= e($key) ?>">
                        <?php foreach (($scopeOptions[$key] ?? []) as $targetId => $label): ?>
                            <?php $checked = in_array((int) $targetId, $selectedScopes[$key] ?? [], true); ?>
                            <label class="flex items-center gap-2.5 px-3.5 py-2 text-sm text-dark hover:bg-bg-soft/60 cursor-pointer <?= $checked ? 'bg-bg-soft/40' : '' ?>" data-scope-item>
                                <input type="checkbox" name="scopes[<?= e($key) ?>][]" value="<?= (int) $targetId ?>" <?= $checked ? 'checked' : '' ?> class="w-4 h-4 accent-secondary shrink-0" data-scope-checkbox="<?= e($key) ?>">
                                <span class="truncate"><?= e($label) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php $firstPanel = false; endforeach; ?>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="admin-label" for="promo-start">Thời gian bắt đầu</label>
                <input id="promo-start" type="datetime-local" name="starts_at"
                    value="<?= e(str_replace(' ', 'T', substr((string) ($promo['starts_at'] ?? ''), 0, 16))) ?>" class="admin-input">
            </div>
            <div>
                <label class="admin-label" for="promo-end">Thời gian kết thúc</label>
                <input id="promo-end" type="datetime-local" name="ends_at"
                    value="<?= e(str_replace(' ', 'T', substr((string) ($promo['ends_at'] ?? ''), 0, 16))) ?>" class="admin-input">
            </div>
        </div>

        <label class="inline-flex items-center gap-2 text-sm font-semibold text-dark cursor-pointer">
            <input type="checkbox" name="is_public" <?= ($promo['is_public'] ?? true) ? 'checked' : '' ?> class="w-4 h-4 accent-secondary">
            Hiển thị công khai trên trang Kho khuyến mãi
        </label>

        <div class="pt-3 border-t border-border flex items-center gap-3">
            <button type="submit" class="admin-btn-primary px-6 py-2.5">Lưu Khuyến mãi</button>
            <a href="<?= e(APP_URL . '/admin/vouchers') ?>" class="admin-btn-ghost px-5 py-2.5 no-underline">Hủy</a>
        </div>
    </form>
</div>

<script>
(() => {
    const typeSelect = document.getElementById('promo-type');
    const blocks = document.querySelectorAll('[data-voucher-fields]');
    const maxWrap = document.getElementById('promo-max-discount-wrap');
    const syncType = () => {
        const current = typeSelect.value;
        blocks.forEach((block) => {
            const active = block.dataset.voucherFields === current;
            block.classList.toggle('hidden', !active);
            block.querySelectorAll('input, select').forEach((el) => { el.disabled = !active; });
            if (active && maxWrap) {
                maxWrap.classList.toggle('hidden', block.dataset.supportsMax !== '1');
            }
        });
    };
    typeSelect?.addEventListener('change', syncType);
    syncType();

    const targets = document.getElementById('voucher-targets');
    const tabs = targets.querySelectorAll('[data-scope-tab]');
    const panels = targets.querySelectorAll('[data-scope-panel]');
    tabs.forEach((tab) => tab.addEventListener('click', () => {
        const key = tab.dataset.scopeTab;
        tabs.forEach((t) => {
            const active = t.dataset.scopeTab === key;
            t.classList.toggle('bg-secondary', active);
            t.classList.toggle('text-white', active);
            t.classList.toggle('border-secondary', active);
            t.classList.toggle('bg-white', !active);
            t.classList.toggle('text-dark', !active);
            t.classList.toggle('border-border', !active);
        });
        panels.forEach((p) => p.classList.toggle('hidden', p.dataset.scopePanel !== key));
    }));
    const updateCount = (key) => {
        const cnt = targets.querySelectorAll(`[data-scope-checkbox="${key}"]:checked`).length;
        const badge = targets.querySelector(`[data-scope-count="${key}"]`);
        if (badge) { badge.textContent = String(cnt); badge.classList.toggle('hidden', cnt === 0); }
    };
    targets.querySelectorAll('[data-scope-checkbox]').forEach((cb) => cb.addEventListener('change', () => updateCount(cb.dataset.scopeCheckbox)));
    targets.querySelectorAll('[data-scope-clear]').forEach((btn) => btn.addEventListener('click', () => {
        const key = btn.dataset.scopeClear;
        targets.querySelectorAll(`[data-scope-checkbox="${key}"]:checked`).forEach((cb) => { cb.checked = false; });
        updateCount(key);
    }));
    targets.querySelectorAll('[data-target-search]').forEach((search) => search.addEventListener('input', () => {
        const q = search.value.toLocaleLowerCase().trim();
        targets.querySelectorAll(`[data-scope-list="${search.dataset.targetSearch}"] [data-scope-item]`).forEach((row) => {
            row.classList.toggle('hidden', !row.textContent.toLocaleLowerCase().includes(q));
        });
    }));

    // Searchable product comboboxes with thumbnails
    const norm = (s) => String(s || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/gi, 'd').toLocaleLowerCase().trim();
    document.querySelectorAll('[data-product-combobox]').forEach((box) => {
        const valInput = box.querySelector('[data-pcombo-value]');
        const searchInput = box.querySelector('[data-pcombo-search]');
        const clearBtn = box.querySelector('[data-pcombo-clear]');
        const toggleBtn = box.querySelector('[data-pcombo-toggle]');
        const dropdown = box.querySelector('[data-pcombo-dropdown]');
        const emptyEl = box.querySelector('[data-pcombo-empty]');
        const options = Array.from(box.querySelectorAll('[data-pcombo-option]'));
        let selectedName = searchInput?.value || '';

        const filter = (q) => {
            const nq = norm(q);
            let vis = 0;
            options.forEach((opt) => {
                const match = nq === '' || norm(opt.dataset.optName || opt.textContent).includes(nq);
                opt.style.display = match ? '' : 'none';
                if (match) vis++;
            });
            if (emptyEl) emptyEl.classList.toggle('hidden', vis > 0);
        };
        const close = () => {
            dropdown?.classList.add('hidden');
            if (searchInput) searchInput.value = selectedName;
            filter('');
        };
        const select = (id, name) => {
            selectedName = name;
            if (valInput) valInput.value = id;
            if (searchInput) searchInput.value = name;
            clearBtn?.classList.toggle('hidden', id === '0' || id === '');
            close();
        };

        searchInput?.addEventListener('focus', () => { filter(''); dropdown?.classList.remove('hidden'); });
        searchInput?.addEventListener('input', () => { filter(searchInput.value); dropdown?.classList.remove('hidden'); });
        toggleBtn?.addEventListener('click', () => {
            if (dropdown?.classList.contains('hidden')) { filter(''); dropdown.classList.remove('hidden'); searchInput?.focus(); }
            else { close(); }
        });
        clearBtn?.addEventListener('click', () => select('0', ''));
        options.forEach((opt) => opt.addEventListener('click', () => select(opt.dataset.optId || '0', opt.dataset.optName || '')));
        document.addEventListener('click', (e) => { if (!box.contains(e.target)) close(); });
    });
})();
</script>
