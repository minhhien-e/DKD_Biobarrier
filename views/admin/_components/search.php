<?php
/** @var string $searchTerm */
/** @var string $searchLabel */
$searchPath = APP_URL . normalize_request_path();
$selectedFilter = $listFilter['selected'] ?? null;
?>
<form method="GET" action="<?= e($searchPath) ?>" role="search" class="admin-search">
    <input type="search" name="q" value="<?= e($searchTerm) ?>" placeholder="<?= e($searchLabel) ?>"
        aria-label="<?= e($searchLabel) ?>" class="admin-input admin-search-input">
    <?php if (isset($listFilter)): ?>
        <?php
        $allLabel = $t('admin.filter_all', ['label' => $listFilter['label']]);
        $currentLabel = $allLabel;
        if ($selectedFilter !== null) {
            $currentLabel = $listFilter['options'][$selectedFilter] ?? $t('admin.selected_unavailable');
        }
        ?>
        <div class="admin-combobox" data-searchable-select>
            <input type="hidden" name="<?= e($listFilter['name']) ?>" value="<?= $selectedFilter !== null ? (int) $selectedFilter : '' ?>" data-combobox-value>
            <button type="button" class="admin-input admin-search-select admin-combobox-trigger" data-combobox-trigger aria-expanded="false" aria-label="<?= e($listFilter['label']) ?>">
                <span class="truncate" data-combobox-label><?= e($currentLabel) ?></span>
                <svg class="w-4 h-4 shrink-0 text-paragraph" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 0 1 1.06.02L10 11.168l3.71-3.938a.75.75 0 1 1 1.08 1.04l-4.25 4.5a.75.75 0 0 1-1.08 0l-4.25-4.5a.75.75 0 0 1 .02-1.06Z" clip-rule="evenodd"/>
                </svg>
            </button>
            <div class="admin-combobox-panel hidden" data-combobox-panel>
                <div class="p-2 border-b border-border bg-surface">
                    <input type="search" data-combobox-search placeholder="Tìm <?= e(mb_strtolower($listFilter['label'], 'UTF-8')) ?>..." class="admin-input py-1.5 text-xs">
                </div>
                <div class="max-h-56 overflow-y-auto p-1" data-combobox-list>
                    <button type="button"
                        data-combobox-option
                        data-value=""
                        data-label="<?= e($allLabel) ?>"
                        class="admin-combobox-option <?= $selectedFilter === null ? 'is-selected' : '' ?>">
                        <?= e($allLabel) ?>
                    </button>
                    <?php foreach ($listFilter['options'] as $id => $label): ?>
                        <button type="button"
                            data-combobox-option
                            data-value="<?= (int) $id ?>"
                            data-label="<?= e($label) ?>"
                            class="admin-combobox-option <?= $selectedFilter === (int) $id ? 'is-selected' : '' ?>">
                            <?= e($label) ?>
                        </button>
                    <?php endforeach; ?>
                    <p data-combobox-empty class="hidden m-0 px-2.5 py-2 text-xs text-paragraph">Không tìm thấy kết quả.</p>
                </div>
            </div>
        </div>
    <?php endif; ?>
    <button type="submit" class="admin-btn-ghost"><?= e($t('admin.search')) ?></button>
    <?php if ($searchTerm !== '' || $selectedFilter !== null): ?>
        <a href="<?= e($searchPath) ?>" class="admin-btn-ghost"><?= e($t('admin.clear_filter')) ?></a>
    <?php endif; ?>
</form>
