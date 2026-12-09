<?php
/**
 * Reusable Admin List Header Component
 * Params: $total (int), $unitLabel (string), $createUrl (string), $createLabel (string)
 */
?>
<div class="flex items-center justify-between mb-6">
    <p class="text-sm text-slate-500">Tổng cộng: <strong><?= (int) $total ?></strong> <?= e($unitLabel) ?></p>
    <a href="<?= e($createUrl) ?>" class="admin-btn-primary">
        <?= e($createLabel) ?>
    </a>
</div>
