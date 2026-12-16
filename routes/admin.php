<?php

/** @var Router $router */

// Dashboard
$router->get('/admin', [AdminDashboardController::class, 'index']);
$router->get('/admin/seo', [AdminSeoOverviewController::class, 'index']);
$router->post('/admin/api/batch-delete', [AdminBatchApiController::class, 'delete']);
$router->get('/admin/schema-page', [AdminSeoSchemaController::class, 'index']);
$router->get('/admin/schema-page/{pageKey}', [AdminSeoSchemaController::class, 'index']);
$router->post('/admin/schema-page/{pageKey}', [AdminSeoSchemaController::class, 'updatePage']);
$router->post('/admin/schema-page/{pageKey}/metadata', [AdminSeoMetaController::class, 'updatePage']);
$router->post('/admin/seo-schema/entity/{type}/{id}', [AdminSeoSchemaController::class, 'updateEntity']);
$router->post('/admin/seo-schema/entity/{type}/{id}/metadata', [AdminSeoMetaController::class, 'updateEntity']);

// Categories CRUD
$router->get('/admin/categories', [AdminCategoryController::class, 'index']);
$router->get('/admin/categories/create', [AdminCategoryController::class, 'create']);
$router->get('/admin/categories/check-slug', [AdminCategoryController::class, 'checkSlug']);
$router->post('/admin/categories/store', [AdminCategoryController::class, 'store']);
$router->get('/admin/categories/edit/{id}', [AdminCategoryController::class, 'edit']);
$router->post('/admin/categories/update/{id}', [AdminCategoryController::class, 'update']);
$router->post('/admin/categories/delete/{id}', [AdminCategoryController::class, 'delete']);

// Products CRUD
$router->get('/admin/products/attributes', [AdminProductController::class, 'attributes']);
$router->post('/admin/products/attributes', [AdminProductController::class, 'saveAttribute']);
$router->post('/admin/products/attributes/delete/{id}', [AdminProductController::class, 'deleteAttribute']);
$router->get('/admin/products', [AdminProductController::class, 'index']);
$router->get('/admin/products/create', [AdminProductController::class, 'create']);
$router->get('/admin/products/check-slug', [AdminProductController::class, 'checkSlug']);
$router->post('/admin/products/store', [AdminProductController::class, 'store']);
$router->get('/admin/products/edit/{id}', [AdminProductController::class, 'edit']);
$router->post('/admin/products/update/{id}', [AdminProductController::class, 'update']);
$router->post('/admin/products/schema/{id}', [AdminSeoSchemaController::class, 'updateProduct']);
$router->post('/admin/products/batch-flags', [AdminProductApiController::class, 'batchUpdateFlags']);
$router->post('/admin/products/group-active', [AdminProductApiController::class, 'toggleGroupActive']);
$router->post('/admin/products/reorder', [AdminProductApiController::class, 'reorderGroups']);
$router->post('/admin/products/delete/{id}', [AdminProductController::class, 'delete']);

$router->get('/admin/vouchers', [AdminVoucherController::class, 'index']);
$router->get('/admin/vouchers/{id}', [AdminVoucherController::class, 'edit']);
$router->post('/admin/vouchers', [AdminVoucherController::class, 'save']);
$router->post('/admin/orders/payment/{id}', [AdminOrderController::class, 'payment']);

// Orders
$router->get('/admin/orders', [AdminOrderController::class, 'index']);
$router->get('/admin/orders/{id}', [AdminOrderController::class, 'show']);
$router->post('/admin/orders/status/{id}', [AdminOrderController::class, 'updateStatus']);

// News CRUD
$router->get('/admin/news', [AdminNewsController::class, 'index']);
$router->get('/admin/news/create', [AdminNewsController::class, 'create']);
$router->get('/admin/news/check-slug', [AdminNewsController::class, 'checkSlug']);
$router->post('/admin/news/store', [AdminNewsController::class, 'store']);
$router->get('/admin/news/edit/{id}', [AdminNewsController::class, 'edit']);
$router->post('/admin/news/update/{id}', [AdminNewsController::class, 'update']);
$router->post('/admin/news/delete/{id}', [AdminNewsController::class, 'delete']);

// News categories CRUD
$router->get(AdminNewsCategoryController::PATH, [AdminNewsCategoryController::class, 'index']);
$router->get(AdminNewsCategoryController::PATH . '/create', [AdminNewsCategoryController::class, 'create']);
$router->get(AdminNewsCategoryController::PATH . '/check-slug', [AdminNewsCategoryController::class, 'checkSlug']);
$router->post(AdminNewsCategoryController::PATH . '/store', [AdminNewsCategoryController::class, 'store']);
$router->get(AdminNewsCategoryController::PATH . '/edit/{id}', [AdminNewsCategoryController::class, 'edit']);
$router->post(AdminNewsCategoryController::PATH . '/update/{id}', [AdminNewsCategoryController::class, 'update']);
$router->post(AdminNewsCategoryController::PATH . '/delete/{id}', [AdminNewsCategoryController::class, 'delete']);

// Reviews CRUD
$router->get('/admin/reviews', [AdminReviewController::class, 'index']);
$router->get('/admin/reviews/create', [AdminReviewController::class, 'create']);
$router->post('/admin/reviews/store', [AdminReviewController::class, 'store']);
$router->get('/admin/reviews/edit/{id}', [AdminReviewController::class, 'edit']);
$router->post('/admin/reviews/update/{id}', [AdminReviewController::class, 'update']);
$router->post('/admin/reviews/delete/{id}', [AdminReviewController::class, 'delete']);


// Site Contents Management
$router->get('/admin/contents', [AdminContentController::class, 'index']);
$router->post('/admin/contents/toggle/{key}', [AdminContentController::class, 'toggleVisibility']);
$router->get('/admin/contents/edit/{key}', [AdminContentController::class, 'edit']);
$router->post('/admin/contents/update/{key}', [AdminContentController::class, 'update']);

// Leads Management
$router->get('/admin/leads', [AdminLeadController::class, 'index']);
$router->post('/admin/leads/status/{id}', [AdminLeadController::class, 'updateStatus']);
$router->post('/admin/leads/delete/{id}', [AdminLeadController::class, 'delete']);
