<?php
$pageHeading = 'Tổng quan (Dashboard)';
$links = [
    'categories' => APP_URL . '/admin/categories',
    'products' => APP_URL . '/admin/products',
    'news' => APP_URL . '/admin/news',
    'reviews' => APP_URL . '/admin/reviews',
    'site_contents' => APP_URL . '/admin/contents',
    'leads' => APP_URL . '/admin/leads',
];
?>
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
    <?php foreach ($stats as $key => $item): ?>
        <a href="<?= e($links[$key]) ?>"
            class="bg-white rounded-xl border border-border p-6 no-underline shadow-sm hover:shadow-md hover:-translate-y-0.5 transition flex items-center justify-between">
            <div>
                <p class="m-0 text-sm font-medium text-paragraph"><?= e($item['label']) ?></p>
                <p class="m-0 mt-2 text-3xl font-bold text-secondary"><?= (int) $item['count'] ?></p>
            </div>
            <span class="text-xs font-semibold text-secondary uppercase">Quản lý →</span>
        </a>
    <?php endforeach; ?>
</div>
