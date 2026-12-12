<?php
/**
 * Reusable Admin Form Action Buttons Component
 * Params: $submitLabel (string), $cancelUrl (string), $cancelLabel (string, optional), $trackUnsaved (bool, optional)
 */
$cancelLabel = $cancelLabel ?? $t('admin.cancel');
$trackUnsaved = $trackUnsaved ?? false;
?>
<div class="pt-4 flex items-center gap-3 border-t border-slate-100">
    <button type="submit" class="admin-btn-primary px-5 py-2.5">
        <?= e($submitLabel) ?>
    </button>
    <a href="<?= e($cancelUrl) ?>" <?= $trackUnsaved ? 'data-back-btn' : '' ?> class="admin-btn-ghost px-4 py-2.5">
        <?= e($cancelLabel) ?>
    </a>
</div>
<?php unset($cancelLabel, $trackUnsaved); ?>
