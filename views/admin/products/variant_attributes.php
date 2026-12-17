<?php
$locale = $product?->languageCode ?? $selectedLang ?? RequestLanguage::DEFAULT;
$selectedAttrIds = array_map('intval', $vg?->attributeIds ?? []);

// Group attributes by key_code (stable across languages) and sort by product's attributeKeyOrder
$groupedByCode = [];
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
    $keyCode = trim((string) ($entry['key_code'] ?? '')) ?: AttributeRepository::keyCodeFromText($keyLabel);
    if ($keyCode === '') {
        $keyCode = 'khac';
    }
    $searchParts = [$keyLabel, $valLabel, '#' . (int) $groupId];
    foreach ($items as $p) {
        $searchParts[] = (string) ($p['key'] ?? '');
        $searchParts[] = (string) ($p['value'] ?? '');
    }
    if (!isset($groupedByCode[$keyCode])) {
        $groupedByCode[$keyCode] = ['label' => $keyLabel, 'options' => []];
    }
    $groupedByCode[$keyCode]['options'][] = [
        'id' => (int) $groupId,
        'value' => $valLabel,
        'search' => trim(implode(' ', array_unique($searchParts))),
    ];
}
$productKeyOrder = $product?->group->attributeKeyOrder ?? [];
$orderRank = array_flip($productKeyOrder);
uksort($groupedByCode, static function (string $a, string $b) use ($orderRank, $groupedByCode): int {
    $ra = $orderRank[$a] ?? PHP_INT_MAX;
    $rb = $orderRank[$b] ?? PHP_INT_MAX;
    if ($ra !== $rb) {
        return $ra <=> $rb;
    }
    return strnatcasecmp($groupedByCode[$a]['label'], $groupedByCode[$b]['label']);
});
$productValOrder = $product?->group->attributeValueOrder ?? [];
$valRank = array_flip($productValOrder);
foreach ($groupedByCode as &$groupData) {
    usort($groupData['options'], static function (array $a, array $b) use ($valRank): int {
        $ra = $valRank[$a['id']] ?? PHP_INT_MAX;
        $rb = $valRank[$b['id']] ?? PHP_INT_MAX;
        if ($ra !== $rb) {
            return $ra <=> $rb;
        }
        return $a['id'] <=> $b['id'];
    });
}
unset($groupData);
?>
<div class="flex flex-col gap-2 pt-2 border-t border-border/60" data-variant-attr-picker>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-semibold text-dark"><?= e($t('attributes.choose')) ?></span>
        <span data-variant-attr-count class="text-xs font-semibold text-secondary">
            <?= count($selectedAttrIds) > 0 ? ('Đã chọn ' . count($selectedAttrIds)) : '' ?>
        </span>
    </div>

    <?php if (empty($groupedByCode)): ?>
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
            <div class="p-3 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3" data-variant-attr-list>
                <?php foreach ($groupedByCode as $keyCode => $groupData): ?>
                    <?php $keyLabel = $groupData['label']; $options = $groupData['options']; ?>
                    <div data-variant-attr-group data-group-key="<?= e($keyLabel) ?>" data-group-code="<?= e($keyCode) ?>" draggable="true" class="rounded-lg bg-surface/50 border border-border/60 p-2.5 flex flex-col gap-2 cursor-grab active:cursor-grabbing transition">
                        <div class="flex items-center justify-between gap-1.5 select-none">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-paragraph"><?= e($keyLabel) ?></span>
                            <span class="text-xs text-paragraph/60 leading-none" title="Kéo thả để đổi thứ tự">⋮⋮</span>
                        </div>
                        <div class="flex flex-wrap gap-1.5" data-variant-attr-options>
                            <?php foreach ($options as $opt): ?>
                                <?php $checked = in_array($opt['id'], $selectedAttrIds, true); ?>
                                <label
                                    data-variant-attr-item
                                    data-attr-id="<?= (int) $opt['id'] ?>"
                                    draggable="true"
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
                <p data-variant-attr-empty class="hidden sm:col-span-2 lg:col-span-3 m-0 px-1 py-2 text-xs text-paragraph text-center">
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
    if (!window.__dkdVariantAttrGroupDragInit) {
        window.__dkdVariantAttrGroupDragInit = true;
        let draggedGroup = null;
        let sourceGrid = null;
        let draggedItem = null;
        let sourceOptionsWrap = null;
        let sourceGroupCode = '';

        const syncAllGridsAndInputs = (order) => {
            document.querySelectorAll('[data-variant-attr-list]').forEach((grid) => {
                const groups = Array.from(grid.querySelectorAll('[data-variant-attr-group]'));
                groups.sort((a, b) => {
                    const ia = order.indexOf(a.dataset.groupCode || '');
                    const ib = order.indexOf(b.dataset.groupCode || '');
                    return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
                });
                const emptyEl = grid.querySelector('[data-variant-attr-empty]');
                groups.forEach((g) => (emptyEl ? grid.insertBefore(g, emptyEl) : grid.appendChild(g)));
            });

            const inputWrap = document.querySelector('[data-attr-key-order-inputs]');
            if (inputWrap) {
                inputWrap.innerHTML = '';
                order.forEach((code) => {
                    if (!code) return;
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'attribute_key_order[]';
                    inp.value = code;
                    inputWrap.appendChild(inp);
                });
            }
        };

        const syncAllValueOrderAndInputs = (groupCode, itemOrder) => {
            document.querySelectorAll(`[data-variant-attr-group][data-group-code="${CSS.escape(groupCode)}"] [data-variant-attr-options]`).forEach((wrap) => {
                const items = Array.from(wrap.querySelectorAll('[data-variant-attr-item]'));
                items.sort((a, b) => {
                    const ia = itemOrder.indexOf(a.dataset.attrId || '');
                    const ib = itemOrder.indexOf(b.dataset.attrId || '');
                    return (ia === -1 ? 999 : ia) - (ib === -1 ? 999 : ib);
                });
                items.forEach((it) => wrap.appendChild(it));
            });

            const firstGrid = document.querySelector('[data-variant-attr-list]');
            const valInputWrap = document.querySelector('[data-attr-val-order-inputs]');
            if (firstGrid && valInputWrap) {
                const allIds = Array.from(firstGrid.querySelectorAll('[data-variant-attr-item]'))
                    .map((el) => el.dataset.attrId || '')
                    .filter(Boolean);
                valInputWrap.innerHTML = '';
                allIds.forEach((id) => {
                    const inp = document.createElement('input');
                    inp.type = 'hidden';
                    inp.name = 'attribute_value_order[]';
                    inp.value = id;
                    valInputWrap.appendChild(inp);
                });
            }
        };

        document.addEventListener('dragstart', (e) => {
            const item = e.target.closest('label[data-variant-attr-item]');
            if (item) {
                draggedItem = item;
                sourceOptionsWrap = item.closest('[data-variant-attr-options]');
                sourceGroupCode = item.closest('[data-variant-attr-group]')?.dataset.groupCode || '';
                item.classList.add('opacity-50', 'ring-2', 'ring-secondary');
                if (e.dataTransfer) {
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', item.dataset.attrId || '');
                }
                return;
            }
            const group = e.target.closest('[data-variant-attr-group]');
            if (!group) return;
            draggedGroup = group;
            sourceGrid = group.closest('[data-variant-attr-list]');
            group.classList.add('opacity-50', 'ring-2', 'ring-secondary');
            if (e.dataTransfer) {
                e.dataTransfer.effectAllowed = 'move';
                e.dataTransfer.setData('text/plain', group.dataset.groupCode || '');
            }
        });

        document.addEventListener('dragover', (e) => {
            if (draggedItem && sourceOptionsWrap) {
                const targetItem = e.target.closest('label[data-variant-attr-item]');
                if (!targetItem || targetItem === draggedItem || targetItem.closest('[data-variant-attr-options]') !== sourceOptionsWrap) return;
                e.preventDefault();
                const rect = targetItem.getBoundingClientRect();
                const after = (e.clientX - rect.left) > (rect.width / 2);
                sourceOptionsWrap.insertBefore(draggedItem, after ? targetItem.nextSibling : targetItem);
                return;
            }
            if (!draggedGroup || !sourceGrid) return;
            const target = e.target.closest('[data-variant-attr-group]');
            if (!target || target === draggedGroup || target.closest('[data-variant-attr-list]') !== sourceGrid) return;
            e.preventDefault();
            const rect = target.getBoundingClientRect();
            const after = (e.clientX - rect.left) > (rect.width / 2);
            sourceGrid.insertBefore(draggedGroup, after ? target.nextSibling : target);
        });

        document.addEventListener('dragend', () => {
            if (draggedItem && sourceOptionsWrap) {
                draggedItem.classList.remove('opacity-50', 'ring-2', 'ring-secondary');
                const itemOrder = Array.from(sourceOptionsWrap.querySelectorAll('[data-variant-attr-item]'))
                    .map((el) => el.dataset.attrId || '')
                    .filter(Boolean);
                const code = sourceGroupCode;
                draggedItem = null;
                sourceOptionsWrap = null;
                sourceGroupCode = '';
                if (code && itemOrder.length) syncAllValueOrderAndInputs(code, itemOrder);
                return;
            }
            if (!draggedGroup || !sourceGrid) return;
            draggedGroup.classList.remove('opacity-50', 'ring-2', 'ring-secondary');
            const order = Array.from(sourceGrid.querySelectorAll('[data-variant-attr-group]'))
                .map((g) => g.dataset.groupCode || '')
                .filter(Boolean);
            draggedGroup = null;
            sourceGrid = null;
            if (order.length) syncAllGridsAndInputs(order);
        });
    }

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
