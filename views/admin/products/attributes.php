<?php
$langOrder = ['vi' => 0, 'en' => 1, 'ja' => 2];
$sortedLanguages = array_values($languages ?? []);
usort($sortedLanguages, static function ($a, $b) use ($langOrder): int {
    $oa = $langOrder[$a->code] ?? 99;
    $ob = $langOrder[$b->code] ?? 99;
    return $oa <=> $ob ?: strcmp($a->code, $b->code);
});
$defaultCode = $sortedLanguages[0]->code ?? 'vi';
$searchQuery = trim((string) ($_GET['search'] ?? ''));

$filteredGroups = [];
foreach (($groups ?? []) as $gid => $entry) {
    $items = $entry['items'] ?? [];
    if ($searchQuery !== '') {
        $haystack = '#' . $gid;
        foreach ($items as $code => $pair) {
            $haystack .= ' ' . ($pair['key'] ?? '') . ' ' . ($pair['value'] ?? '') . ' ' . $code;
        }
        if (mb_stripos($haystack, $searchQuery, 0, 'UTF-8') === false) {
            continue;
        }
    }
    $filteredGroups[$gid] = $entry;
}

// Group rows by primary key (VI first, fallback to first translation)
$groupedByKey = [];
foreach ($filteredGroups as $gid => $entry) {
    $items = $entry['items'] ?? [];
    $primary = $items['vi'] ?? (reset($items) ?: ['key' => '', 'value' => '']);
    $keyLabel = trim((string) ($primary['key'] ?? '')) ?: 'Khác';
    $groupedByKey[$keyLabel][$gid] = $entry;
}
ksort($groupedByKey, SORT_NATURAL | SORT_FLAG_CASE);
?>

<?php if (!empty($migrationNotice)): ?>
    <div class="mb-5 p-4 rounded-xl bg-amber-50 border border-amber-200 text-sm text-amber-900">
        <strong>Cần cập nhật cơ sở dữ liệu:</strong> <?= e($migrationNotice) ?>
    </div>
<?php endif; ?>

<!-- Top toolbar matching Quản lý Sản phẩm -->
<div class="flex flex-wrap items-center justify-between gap-3 mb-4">
    <div class="flex items-center gap-3">
        <a href="<?= e(APP_URL) ?>/admin/products" class="admin-btn-ghost text-xs px-3 py-1.5 no-underline">← Sản phẩm</a>
        <span class="text-sm text-paragraph">Tổng cộng: <strong class="text-dark"><?= count($filteredGroups) ?></strong> thuộc tính</span>
    </div>

    <form method="GET" action="<?= e(APP_URL) ?>/admin/products/attributes" class="flex flex-wrap items-center gap-2">
        <div class="w-full sm:w-72">
            <input
                type="search"
                name="search"
                value="<?= e($searchQuery) ?>"
                placeholder="Tìm tên (key) hoặc giá trị (value)..."
                class="admin-input"
                data-attr-live-search
            >
        </div>
        <button type="submit" class="admin-btn-ghost px-4 py-2 text-xs shrink-0">Tìm</button>
        <?php if ($searchQuery !== ''): ?>
            <a href="<?= e(APP_URL) ?>/admin/products/attributes" class="admin-btn-ghost px-3 py-2 text-xs no-underline shrink-0">Xóa lọc</a>
        <?php endif; ?>
    </form>

    <button type="button" data-open-attr-modal="0" class="admin-btn-primary px-4 py-2 text-xs shrink-0">
        + Thêm thuộc tính
    </button>
</div>

<!-- Table matching Quản lý Sản phẩm -->
<div class="admin-card overflow-x-auto">
    <table class="admin-table admin-table-compact">
        <thead>
            <tr>
                <th>Thuộc tính (Key)</th>
                <th>Giá trị (Value)</th>
                <th>Ngôn ngữ</th>
                <th class="text-right">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($filteredGroups)): ?>
                <tr>
                    <td colspan="4" class="text-center py-8 text-paragraph">
                        <?= $searchQuery !== '' ? 'Không tìm thấy thuộc tính phù hợp.' : 'Chưa có thuộc tính nào.' ?>
                    </td>
                </tr>
            <?php else: ?>
                <tr data-attr-no-results hidden><td colspan="4" class="text-center py-8 text-paragraph">Không tìm thấy thuộc tính phù hợp.</td></tr>
                <?php foreach ($groupedByKey as $keyLabel => $groupEntries): ?>
                    <?php
                        $firstEntry = reset($groupEntries);
                        $prefillKeys = [];
                        foreach (($firstEntry['items'] ?? []) as $langCode => $pair) {
                            $prefillKeys[$langCode] = ['key' => $pair['key'] ?? '', 'value' => ''];
                        }
                    ?>
                    <tr class="bg-bg-soft/70 hover:bg-bg-soft cursor-pointer select-none transition-colors" data-attr-group-header="<?= e($keyLabel) ?>" data-collapsed="0">
                        <td colspan="3" class="py-2.5">
                            <button type="button" aria-expanded="true" data-toggle-group="<?= e($keyLabel) ?>" class="inline-flex items-center bg-transparent border-0 p-0 cursor-pointer text-left">
                                <span aria-hidden="true" data-group-chevron class="inline-block mr-1.5 text-xs text-secondary transition-transform duration-200">▾</span>
                                <span class="text-xs font-bold uppercase tracking-wide text-secondary"><?= e($keyLabel) ?></span>
                                <span class="ml-2 text-[11px] text-paragraph font-normal">(<?= count($groupEntries) ?> giá trị)</span>
                            </button>
                        </td>
                        <td class="py-2.5 text-right">
                            <button
                                type="button"
                                data-open-attr-modal="0"
                                data-attr-items="<?= e(json_encode($prefillKeys, JSON_UNESCAPED_UNICODE)) ?>"
                                class="text-xs font-semibold text-secondary hover:underline bg-transparent border-0 cursor-pointer"
                            >+ Thêm giá trị</button>
                        </td>
                    </tr>
                    <?php foreach ($groupEntries as $groupId => $entry): ?>
                        <?php
                            $items = $entry['items'] ?? [];
                            $primary = $items['vi'] ?? (reset($items) ?: ['key' => '', 'value' => '']);
                            $searchBlob = '#' . $groupId . ' ' . $keyLabel;
                            foreach ($items as $c => $p) {
                                $searchBlob .= ' ' . ($p['key'] ?? '') . ' ' . ($p['value'] ?? '') . ' ' . $c;
                            }
                        ?>
                        <tr data-attr-row data-group-key="<?= e($keyLabel) ?>" data-search-text="<?= e($searchBlob) ?>">
                            <td class="font-semibold text-dark pl-6"><?= e($primary['key'] ?? '—') ?></td>
                            <td class="text-sm text-secondary font-semibold"><?= e($primary['value'] ?? '—') ?></td>
                            <td>
                                <div class="flex flex-wrap items-center gap-1">
                                    <?php foreach ($sortedLanguages as $language): ?>
                                        <?php if (!empty($items[$language->code]['key']) || !empty($items[$language->code]['value'])): ?>
                                            <span class="px-1.5 py-0.5 rounded bg-surface border border-border text-[11px] font-bold uppercase text-dark">
                                                <?= e(strtoupper($language->code)) ?>
                                            </span>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button
                                        type="button"
                                        data-open-attr-modal="<?= (int) $groupId ?>"
                                        data-attr-items="<?= e(json_encode($items, JSON_UNESCAPED_UNICODE)) ?>"
                                        class="px-3 py-1 rounded-lg bg-bg-soft text-secondary text-xs font-semibold border border-border/60 cursor-pointer hover:bg-secondary hover:text-white transition"
                                    >Sửa</button>
                                    <form method="post" action="<?= e(APP_URL . '/admin/products/attributes/delete/' . (int) $groupId) ?>"
                                        class="inline"
                                        onsubmit="return confirm('Xóa thuộc tính này và tất cả bản dịch của nó?');">
                                        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
                                        <button type="submit" class="px-3 py-1 rounded-lg bg-red-50 text-red-600 text-xs font-semibold border border-red-200 cursor-pointer hover:bg-red-600 hover:text-white transition">
                                            Xóa
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- Create / Edit Attribute Modal -->
<dialog id="attr-modal" style="margin:auto; width:min(36rem, calc(100% - 2rem)); max-height:calc(100% - 2rem); overflow:auto" class="rounded-2xl bg-white" aria-labelledby="attr-modal-title">
    <div class="bg-white rounded-2xl border border-border shadow-xl w-full max-w-xl p-6 flex flex-col gap-4">
        <div class="flex items-center justify-between gap-3 pb-3 border-b border-border">
            <h2 id="attr-modal-title" class="m-0 text-base font-bold text-dark">Thêm thuộc tính mới</h2>
            <button type="button" data-close-attr-modal aria-label="Đóng"
                class="w-8 h-8 rounded-full bg-surface text-paragraph hover:text-dark border-0 cursor-pointer font-bold">×</button>
        </div>

        <form method="post" action="<?= e(APP_URL) ?>/admin/products/attributes" class="flex flex-col gap-4" id="attr-modal-form">
            <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="group_id" id="attr-modal-group-id" value="0">

            <div class="flex flex-wrap items-center gap-1.5" role="tablist">
                <?php foreach ($sortedLanguages as $language): ?>
                    <?php $code = $language->code; $isActive = $code === $defaultCode; ?>
                    <button
                        type="button"
                        role="tab"
                        data-modal-lang-tab="<?= e($code) ?>"
                        class="px-3 py-1.5 rounded-lg text-xs font-bold uppercase tracking-wide border transition cursor-pointer <?= $isActive ? 'bg-secondary text-white border-secondary' : 'bg-white text-dark border-border hover:border-secondary/60' ?>"
                    ><?= e(strtoupper($code)) ?></button>
                <?php endforeach; ?>
            </div>

            <?php foreach ($sortedLanguages as $language): ?>
                <?php $code = $language->code; $isActive = $code === $defaultCode; ?>
                <div data-modal-lang-panel="<?= e($code) ?>" class="grid grid-cols-1 sm:grid-cols-2 gap-3 <?= $isActive ? '' : 'hidden' ?>">
                    <div>
                        <label class="admin-label text-xs">Tên (Key) · <?= e($language->name) ?></label>
                        <input
                            class="admin-input"
                            name="items[<?= e($code) ?>][key]"
                            id="attr-key-<?= e($code) ?>" data-modal-key="<?= e($code) ?>"
                            maxlength="120"
                            placeholder="<?= $code === 'en' ? 'VD: Volume' : ($code === 'ja' ? 'VD: 容量' : 'VD: Dung tích') ?>"
                        >
                    </div>
                    <div>
                        <label class="admin-label text-xs">Giá trị (Value) · <?= e($language->name) ?></label>
                        <input
                            class="admin-input"
                            name="items[<?= e($code) ?>][value]"
                            id="attr-value-<?= e($code) ?>" data-modal-value="<?= e($code) ?>"
                            maxlength="255"
                            placeholder="VD: 20ml"
                        >
                    </div>
                </div>
            <?php endforeach; ?>

            <div class="pt-3 border-t border-border flex items-center justify-end gap-2">
                <button type="button" data-close-attr-modal class="admin-btn-ghost px-4 py-2 text-xs">Hủy</button>
                <button type="submit" class="admin-btn-primary px-5 py-2 text-xs">Lưu thuộc tính</button>
            </div>
        </form>
    </div>
</dialog>

<script>
(() => {
    const modal = document.getElementById('attr-modal');
    if (modal && modal.parentElement !== document.body) {
        document.body.appendChild(modal);
    }
    const titleEl = document.getElementById('attr-modal-title');
    const groupInput = document.getElementById('attr-modal-group-id');
    const tabs = modal.querySelectorAll('[data-modal-lang-tab]');
    const panels = modal.querySelectorAll('[data-modal-lang-panel]');
    const defaultLang = <?= json_encode($defaultCode) ?>;

    const activateLang = (code) => {
        tabs.forEach((t) => {
            const active = t.dataset.modalLangTab === code;
            t.classList.toggle('bg-secondary', active);
            t.classList.toggle('text-white', active);
            t.classList.toggle('border-secondary', active);
            t.classList.toggle('bg-white', !active);
            t.classList.toggle('text-dark', !active);
            t.classList.toggle('border-border', !active);
        });
        panels.forEach((p) => p.classList.toggle('hidden', p.dataset.modalLangPanel !== code));
    };

    tabs.forEach((t) => t.addEventListener('click', () => activateLang(t.dataset.modalLangTab)));

    const openModal = (groupId, items) => {
        groupInput.value = String(groupId);
        titleEl.textContent = groupId > 0 ? 'Sửa thuộc tính' : 'Thêm thuộc tính mới';
        modal.querySelectorAll('[data-modal-key]').forEach((inp) => {
            const c = inp.dataset.modalKey;
            inp.value = items[c]?.key || '';
        });
        modal.querySelectorAll('[data-modal-value]').forEach((inp) => {
            const c = inp.dataset.modalValue;
            inp.value = items[c]?.value || '';
        });
        tabs.forEach((t) => {
            const c = t.dataset.modalLangTab;
            const has = Boolean(items[c]?.key || items[c]?.value);
            t.textContent = (groupId > 0 && !has ? '+ ' : '') + c.toUpperCase();
        });
        activateLang(defaultLang);
        modal.showModal();
        const panel = Array.from(panels).find((p) => p.dataset.modalLangPanel === defaultLang);
        panel?.querySelector(items[defaultLang]?.key ? '[data-modal-value]' : '[data-modal-key]')?.focus();
    };

    const closeModal = () => {
        modal.close();
    };

    document.querySelectorAll('[data-open-attr-modal]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const gid = Number(btn.dataset.openAttrModal || 0);
            const items = btn.dataset.attrItems ? JSON.parse(btn.dataset.attrItems) : {};
            openModal(gid, items);
        });
    });
    modal.querySelectorAll('[data-close-attr-modal]').forEach((btn) => btn.addEventListener('click', closeModal));
    modal.addEventListener('click', (e) => { if (e.target === modal) closeModal(); });


    const search = document.querySelector('[data-attr-live-search]');
    const groups = Array.from(document.querySelectorAll('[data-attr-group-header]')).map((header) => ({
        header,
        toggle: header.querySelector('[data-toggle-group]'),
        rows: document.querySelectorAll(`[data-attr-row][data-group-key="${CSS.escape(header.dataset.attrGroupHeader)}"]`),
    }));
    const refresh = () => {
        const query = (search?.value || '').trim().toLocaleLowerCase();
        let matches = 0;
        groups.forEach(({ header, toggle, rows }) => {
            let count = 0;
            const expanded = header.dataset.collapsed !== '1';
            rows.forEach((row) => {
                const match = (row.dataset.searchText || '').toLocaleLowerCase().includes(query);
                if (match) count++;
                row.hidden = !expanded || !match;
            });
            header.hidden = count === 0;
            toggle?.setAttribute('aria-expanded', String(expanded));
            const chevron = header.querySelector('[data-group-chevron]');
            if (chevron) chevron.style.transform = expanded ? '' : 'rotate(-90deg)';
            matches += count;
        });
        const empty = document.querySelector('[data-attr-no-results]');
        if (empty) empty.hidden = matches > 0;
    };
    groups.forEach(({ header }) => {
        header.addEventListener('click', (e) => {
            if (e.target.closest('[data-open-attr-modal]')) return;
            header.dataset.collapsed = header.dataset.collapsed === '1' ? '0' : '1';
            refresh();
        });
    });
    search?.addEventListener('input', () => {
        groups.forEach(({ header }) => { header.dataset.collapsed = '0'; });
        refresh();
    });
})();
</script>
