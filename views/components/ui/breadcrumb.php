<?php
$breadcrumbs = $breadcrumbs ?? [];
if (empty($breadcrumbs)) {
    return;
}
$lastIndex = count($breadcrumbs) - 1;
?>
<nav aria-label="Breadcrumb" class="py-4">
    <ol class="flex flex-wrap items-center gap-2 list-none m-0 p-0 text-dark text-sm">
        <?php foreach ($breadcrumbs as $index => $crumb): ?>
            <?php
            $crumbName = $crumb['name'] ?? '';
            $crumbUrl = $crumb['url'] ?? null;
            $isLast = ($index === $lastIndex);
            ?>
            <li class="inline-flex items-center gap-2 breadcrumb-item <?= $isLast ? 'is-current' : '' ?>">
                <?php if (!$isLast && $crumbUrl): ?>
                    <a href="<?= htmlspecialchars($crumbUrl, ENT_QUOTES, 'UTF-8') ?>"
                        class="no-underline text-dark hover:text-secondary transition-colors">
                        <?= htmlspecialchars($crumbName, ENT_QUOTES, 'UTF-8') ?>
                    </a>
                <?php else: ?>
                    <span <?= $isLast ? 'aria-current="page"' : '' ?>>
                        <?= htmlspecialchars($crumbName, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                <?php endif; ?>

                <?php if (!$isLast): ?>
                    <span aria-hidden="true" class="opacity-70">&gt;</span>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ol>
</nav>
<?php unset($breadcrumbs); ?>