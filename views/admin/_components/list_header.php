<?php
/**
 * Reusable Admin List Header Component
 * Params: $total (int), $unitLabel (string), $createUrl (string|null), $createLabel (string|null)
 */
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-6">
    <div class="flex items-center gap-4">
        <p class="m-0 text-sm text-slate-500"><?= e($t('admin.total')) ?> <strong data-bulk-total><?= (int) $total ?></strong> <?= e($unitLabel) ?></p>
        <button type="button" data-bulk-delete-btn class="admin-btn-danger hidden py-1.5 px-3 text-xs">
            <?= e($t('admin.delete_selected')) ?> (<span data-bulk-count>0</span>)
        </button>
    </div>

    <?php if (isset($searchTerm, $searchLabel)): ?>
        <?php require VIEWS_PATH . '/admin/_components/search.php'; ?>
    <?php endif; ?>

    <?php if (!empty($createUrl) && !empty($createLabel)): ?>
        <a href="<?= e($createUrl) ?>" class="admin-btn-primary">
            <?= e($createLabel) ?>
        </a>
    <?php endif; ?>
</div>
<?php if (($searchTerm ?? '') !== '' && $total === 0): ?>
    <p class="mb-3 text-sm text-paragraph"><?= e($t('admin.no_results', ['query' => $searchTerm])) ?></p>
<?php elseif (($listFilter['selected'] ?? null) !== null && $total === 0): ?>
    <p class="mb-3 text-sm text-paragraph"><?= e($t('admin.no_filter_results')) ?></p>
<?php endif; ?>
<?php unset($createUrl, $createLabel); ?>
