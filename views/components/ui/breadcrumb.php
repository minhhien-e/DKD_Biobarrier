<?php
if (empty($breadcrumbs)) {
    return;
}
$lastIndex = count($breadcrumbs) - 1;
?>
<nav aria-label="<?= e($breadcrumbNavigationLabel) ?>" class="py-4">
    <ol class="flex flex-wrap items-center gap-2 list-none m-0 p-0 text-dark text-sm">
        <?php foreach ($breadcrumbs as $index => $crumb): ?>
            <?php
            $isLast = ($index === $lastIndex);
            ?>
            <li class="inline-flex items-center gap-2 breadcrumb-item <?= $isLast ? 'is-current' : '' ?>">
                <?php if (!$isLast): ?>
                    <a href="<?= e($crumb->url) ?>"
                        class="no-underline text-dark hover:text-secondary transition-colors">
                        <?= e($crumb->label) ?>
                    </a>
                <?php else: ?>
                    <span <?= $isLast ? 'aria-current="page"' : '' ?>>
                        <?= e($crumb->label) ?>
                    </span>
                <?php endif; ?>

                <?php if (!$isLast): ?>
                    <span aria-hidden="true" class="opacity-70">&gt;</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
