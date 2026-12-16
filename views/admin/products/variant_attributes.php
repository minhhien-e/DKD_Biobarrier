<?php
$locale = $product?->languageCode ?? $selectedLang ?? RequestLanguage::DEFAULT;
$selectedAttrIds = array_map('intval', $vg?->attributeIds ?? []);

// Group attributes by localized key (e.g. "Dung tích" => [ [id, value, searchText], ... ])
$groupedByKey = [];
foreach (($attributeCatalog ?? []) as $groupId => $entry) {
    $items = $entry['items'] ?? [];
    $pair = $items[$locale] ?? $items['vi'] ?? (reset($items) ?: ['key' => '', 'value' => '']);
    $keyLabel = trim((string) ($pair['key'] ?? ''));
    $valLabel = trim((string) ($pair['value'] ?? ''));
    if ($keyLabel === '') {
        $keyLabel = 'Khác';
    }
    if ($valLabel === '') {
        $valLabel = '#' . (int) $groupId;
    }
    $searchParts = [$keyLabel, $valLabel, '#' . (int) $groupId];
    foreach ($items as $p) {
        $searchParts[] = (string) ($p['key'] ?? '');
        $searchParts[] = (string) ($p['value'] ?? '');
    }
    $groupedByKey[$keyLabel][] = [
        'id' => (int) $groupId,
        'value' => $valLabel,
        'search' => trim(implode(' ', array_unique($searchParts))),
    ];
}
ksort($groupedByKey, SORT_NATURAL | SORT_FLAG_CASE);
?>
<div class="flex flex-col gap-2 pt-2 border-t border-border/60" data-variant-attr-picker>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-semibold text-dark"><?= e($t('attributes.choose')) ?></span>
        <span data-variant-attr-count class="text-xs font-semibold text-secondary">
            <?= count($selectedAttrIds) > 0 ? ('Đã chọn ' . count($selectedAttrIds)) : '' ?>
        </span>
    </div>

    <?php if (empty($groupedByKey)): ?>
        <a class="admin-btn-ghost text-xs px-3 py-1.5 w-fit no-underline" href="<?= e(APP_URL) ?>/admin/products/attributes">
            <?= e($t('attributes.empty_catalog')) ?>
        </a>
    <?php else: ?>
        <?php if ($vg && $vg->attributeIds === null && $v?->getDisplayLabel()): ?>
            <small class="text-xs text-paragraph"><?= e($t('attributes.legacy', ['labels' => $v?->getDisplayLabel() ?? ''])) ?></small>
        <?php endif; ?>

        <div class="rounded-lg border border-border bg-white overflow-hidden">
            <div class="p-2 border-b border-border bg-surface">
                <input
                    type="search"
                    data-variant-attr-search
                    placeholder="Tìm thuộc tính theo tên (key) hoặc giá trị (value)..."
                    aria-label="Tìm thuộc tính"
                    class="admin-input py-1.5 text-xs"
                >
            </div>
            <div class="max-h-44 overflow-y-auto p-2.5 flex flex-col gap-2.5" data-variant-attr-list>
                <?php foreach ($groupedByKey as $keyLabel => $options): ?>
                    <div data-variant-attr-group data-group-key="<?= e($keyLabel) ?>" class="flex flex-col gap-1.5">
                        <div class="text-[11px] font-bold uppercase tracking-wide text-paragraph px-1">
                            <?= e($keyLabel) ?>
                        </div>
                        <div class="flex flex-wrap gap-1.5">
                            <?php foreach ($options as $opt): ?>
                                <?php $checked = in_array($opt['id'], $selectedAttrIds, true); ?>
                                <label
                                    data-variant-attr-item
                                    data-search-text="<?= e($opt['search']) ?>"
                                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs cursor-pointer transition <?= $checked ? 'bg-bg-soft border-secondary text-secondary font-semibold' : 'bg-white border-border text-dark hover:border-secondary/60' ?>"
                                >
                                    <input
                                        type="checkbox"
                                        name="variants[<?= e($rowIndex) ?>][attribute_ids][]"
                                        value="<?= (int) $opt['id'] ?>"
                                        <?= $checked ? 'checked' : '' ?>
                                        data-variant-attr-cb
                                        class="w-3.5 h-3.5 accent-secondary shrink-0"
                                    >
                                    <span><?= e($opt['value']) ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <p data-variant-attr-empty class="hidden m-0 px-1 py-2 text-xs text-paragraph text-center">
                    Không tìm thấy thuộc tính phù hợp.
                </p>
            </div>
        </div>
        <p data-variant-attr-dup class="hidden m-0 text-xs font-semibold text-red-600">
            Tổ hợp thuộc tính này đang bị trùng với một biến thể khác trong cùng sản phẩm.
        </p>
    <?php endif; ?>
</div>

<?php if (empty($GLOBALS['__dkd_variant_attr_picker_js'])): $GLOBALS['__dkd_variant_attr_picker_js'] = true; ?>
<script>
(() => {
    if (window.__dkdVariantAttrPickerInit) return;
    window.__dkdVariantAttrPickerInit = true;

    document.addEventListener('input', (e) => {
        const search = e.target.closest('[data-variant-attr-search]');
        if (!search) return;
        const picker = search.closest('[data-variant-attr-picker]');
        if (!picker) return;
        const q = search.value.trim().toLocaleLowerCase();
        let visibleTotal = 0;

        picker.querySelectorAll('[data-variant-attr-group]').forEach((group) => {
            const groupKey = (group.dataset.groupKey || '').toLocaleLowerCase();
            const groupMatches = q !== '' && groupKey.includes(q);
            let groupVisible = 0;
            group.querySelectorAll('[data-variant-attr-item]').forEach((item) => {
                const match = q === '' || groupMatches || (item.dataset.searchText || '').toLocaleLowerCase().includes(q);
                item.classList.toggle('hidden', !match);
                if (match) groupVisible++;
            });
            group.classList.toggle('hidden', groupVisible === 0);
            visibleTotal += groupVisible;
        });

        const emptyEl = picker.querySelector('[data-variant-attr-empty]');
        if (emptyEl) emptyEl.classList.toggle('hidden', visibleTotal > 0);
    });

    document.addEventListener('change', (e) => {
        const cb = e.target.closest('[data-variant-attr-cb]');
        if (!cb) return;
        const group = cb.closest('[data-variant-attr-group]');
        const syncStyle = (input) => {
            const label = input.closest('[data-variant-attr-item]');
            if (!label) return;
            label.classList.toggle('bg-bg-soft', input.checked);
            label.classList.toggle('border-secondary', input.checked);
            label.classList.toggle('text-secondary', input.checked);
            label.classList.toggle('font-semibold', input.checked);
            label.classList.toggle('bg-white', !input.checked);
            label.classList.toggle('border-border', !input.checked);
            label.classList.toggle('text-dark', !input.checked);
        };
        if (cb.checked && group) {
            group.querySelectorAll('[data-variant-attr-cb]').forEach((other) => {
                if (other !== cb && other.checked) {
                    other.checked = false;
                    syncStyle(other);
                }
            });
        }
        syncStyle(cb);
        const picker = cb.closest('[data-variant-attr-picker]');
        const countEl = picker?.querySelector('[data-variant-attr-count]');
        if (countEl) {
            const cnt = picker.querySelectorAll('[data-variant-attr-cb]:checked').length;
            countEl.textContent = cnt > 0 ? ('Đã chọn ' + cnt) : '';
        }
        checkDuplicateCombinations();
    });

    const checkDuplicateCombinations = () => {
        const pickers = Array.from(document.querySelectorAll('[data-variant-attr-picker]'));
        const counts = {};
        const sigs = pickers.map((p) => {
            const ids = Array.from(p.querySelectorAll('[data-variant-attr-cb]:checked'))
                .map((el) => Number(el.value))
                .filter((n) => n > 0)
                .sort((a, b) => a - b);
            const sig = ids.join(',');
            if (sig !== '') counts[sig] = (counts[sig] || 0) + 1;
            return sig;
        });
        let hasDup = false;
        pickers.forEach((p, idx) => {
            const dup = sigs[idx] !== '' && counts[sigs[idx]] > 1;
            if (dup) hasDup = true;
            p.querySelector('[data-variant-attr-dup]')?.classList.toggle('hidden', !dup);
        });
        return hasDup;
    };

    document.addEventListener('submit', (e) => {
        if (e.target.querySelector('[data-variant-attr-picker]') && checkDuplicateCombinations()) {
            e.preventDefault();
            alert('Không được có hai biến thể trùng tổ hợp thuộc tính.');
        }
    });
    checkDuplicateCombinations();
})();
</script>
<?php endif; ?>

<?php
$pickerLabel = $t('attributes.image');
$pickerFileName = 'variant_image_' . $rowIndex;
$pickerHiddenName = "variants[$rowIndex][image]";
$pickerValue = $vg?->image ?? '';
$pickerCompact = true;
require VIEWS_PATH . '/admin/_components/image_picker.php';
?>
