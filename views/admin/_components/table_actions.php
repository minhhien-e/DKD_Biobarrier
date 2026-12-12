<?php
/**
 * Reusable Admin Table Row Actions Component
 * Params: $editUrl (string|null), $deleteUrl (string), $deleteConfirm (string), $csrfToken (string)
 */
?>
<div class="inline-flex items-center gap-2">
    <?php if (!empty($editUrl)): ?>
        <a href="<?= e($editUrl) ?>" class="admin-btn-edit"><?= e($t('admin.edit')) ?></a>
    <?php endif; ?>
    <form method="POST" action="<?= e($deleteUrl) ?>" onsubmit="return confirm('<?= e($deleteConfirm) ?>');">
        <input type="hidden" name="_csrf" value="<?= e($csrfToken) ?>">
        <button type="submit" class="admin-btn-danger"><?= e($t('admin.delete')) ?></button>
    </form>
</div>
<?php unset($editUrl); ?>
