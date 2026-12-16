<?php
$css = [
    CSS_URL . '/admin.css',
];
$js = [
    'https://cdn.jsdelivr.net/npm/tinymce@7.6.1/tinymce.min.js',
    JS_URL . '/admin.js',
    JS_URL . '/admin-seo.js',
    JS_URL . '/admin-product-flags.js',
];

$navLinks = [
    ['key' => 'dashboard', 'label' => $t('admin.dashboard_link'), 'url' => APP_URL . '/admin'],
    ['key' => 'categories', 'label' => $t('admin.categories'), 'url' => APP_URL . '/admin/categories'],
    ['key' => 'products', 'label' => $t('admin.products'), 'url' => APP_URL . '/admin/products'],
    ['key' => 'attributes', 'label' => $t('attributes.title'), 'url' => APP_URL . '/admin/products/attributes'],
    ['key' => 'vouchers', 'label' => 'Voucher', 'url' => APP_URL . '/admin/vouchers'],
    ['key' => 'orders', 'label' => 'Đơn hàng', 'url' => APP_URL . '/admin/orders'],
    ['key' => 'news', 'label' => $t('admin.news'), 'url' => APP_URL . '/admin/news'],
    ['key' => 'news-categories', 'label' => $t('admin.news_categories'), 'url' => APP_URL . AdminNewsCategoryController::PATH],
    ['key' => 'reviews', 'label' => $t('admin.reviews'), 'url' => APP_URL . '/admin/reviews'],
    ['key' => 'contents', 'label' => $t('admin.content'), 'url' => APP_URL . '/admin/contents'],
    ['key' => 'leads', 'label' => $t('admin.leads'), 'url' => APP_URL . '/admin/leads'],
    ['key' => 'seo', 'label' => $t('admin.seo'), 'url' => APP_URL . SeoAdminQuery::PATH],
    ['key' => 'schema-page', 'label' => $t('admin.page_seo'), 'url' => APP_URL . '/admin/schema-page'],
];
$messageKeys = [
    'invalid_data', 'slug_invalid', 'slug_unavailable', 'image_format', 'image_size', 'keep_row',
    'unsaved_leave', 'confirm_delete', 'delete_failed', 'delete_network', 'saving_products', 'update_failed',
    'saved', 'update_network', 'copied', 'copy_selected', 'unsaved', 'json_already', 'json_replace',
    'json_restored', 'json_filled', 'json_confirm_auto', 'json_invalid', 'preview_unsaved',
];
$adminMessages = [];
foreach ($messageKeys as $messageKey) {
    $adminMessages[$messageKey] = $t('feedback.' . $messageKey);
}
$adminMessages['network'] = $t('common.error.network');
$adminMessages['row'] = $t('admin.row');
?>
<div class="min-h-screen flex bg-surface m-0 p-0" data-admin-messages="<?= e(json_encode($adminMessages, JSON_UNESCAPED_UNICODE)) ?>">
    <!-- Sidebar -->
    <aside class="w-64 bg-dark text-white flex flex-col shrink-0">
        <div class="h-16 px-6 border-b border-white/15 flex flex-col justify-center">
            <a href="<?= APP_URL ?>/admin" class="no-underline text-white font-bold text-lg leading-tight tracking-wide block">
                <?= e(APP_NAME) ?>
            </a>
            <span class="text-xs text-primary"><?= e($t('admin.dashboard')) ?></span>
        </div>

        <nav class="flex-1 p-4 flex flex-col gap-1" aria-label="<?= e($t('admin.menu')) ?>">
            <?php foreach ($navLinks as $link): ?>
                <?php $isActive = ($activeMenu ?? '') === $link['key']; ?>
                <a href="<?= e($link['url']) ?>"
                    class="px-4 py-2.5 rounded-lg text-sm font-medium no-underline transition <?= $isActive ? 'bg-secondary text-white' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                    <?= e($link['label']) ?>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="p-4 border-t border-white/15">
            <a href="<?= APP_URL ?>/" target="_blank"
                class="block px-4 py-2 rounded-lg text-sm text-white/80 hover:bg-white/10 hover:text-white no-underline text-center">
                <?= e($t('admin.website')) ?>
            </a>
        </div>
    </aside>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-border px-6 flex items-center justify-between shrink-0">
            <h1 class="m-0 text-lg font-bold text-dark">
                <?= e($pageHeading ?? $t('admin.system')) ?>
            </h1>
            <span class="text-sm font-medium text-paragraph">
                <?= e($t('admin.administrator')) ?>
            </span>
        </header>

        <main class="flex-1 p-6">
            <?php if (!empty($flash)): ?>
                <div
                    class="mb-6 px-4 py-3 rounded-lg text-sm font-medium <?= $flash['type'] === 'error' ? 'bg-red-100 text-red-700 border border-red-200' : 'bg-emerald-100 text-emerald-800 border border-emerald-200' ?>">
                    <?= e($flash['message']) ?>
                </div>
                <div data-flash-toast role="status" aria-live="polite"
                    class="admin-toast <?= $flash['type'] === 'error' ? 'is-error' : '' ?>">
                    <?= $flash['type'] === 'error' ? '✕' : '✓' ?> <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

            <?= $pageContent ?>
        </main>
    </div>
</div>
