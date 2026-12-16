<?php

/** @var Container $container */
$router = $container->make(Router::class);

$router->get('/', [HomeController::class, 'index']);
$router->get('/gioi-thieu', [AboutController::class, 'index']);
$router->get('/san-pham', [ProductController::class, 'index']);
$router->get('/sitemap.xml', [CrawlController::class, 'sitemap']);
$router->get('/robots.txt', [CrawlController::class, 'robots']);

// Form liên hệ & tư vấn phía User
$router->post('/dang-ky-nhan-tin', [LeadController::class, 'storeNewsletter']);
$router->post('/tu-van-san-pham', [LeadController::class, 'storeConsultation']);
// Thanh toán & Đơn hàng phía User
$router->get('/voucher', [VoucherController::class, 'index']);
$router->post('/voucher/luu', [VoucherController::class, 'save']);
$router->post('/api/promotion/preview', [VoucherController::class, 'preview']);
$router->get('/thanh-toan', [CheckoutController::class, 'index']);
$router->post('/thanh-toan/dat-hang', [CheckoutController::class, 'store']);
$router->get('/don-hang', [OrderController::class, 'index']);
$router->post('/don-hang/huy', [OrderController::class, 'cancel']);
$router->post('/don-hang/cap-nhat-dia-chi', [OrderController::class, 'updateAddress']);

// API giỏ hàng phía User
$router->get('/api/cart', [CartController::class, 'index']);
$router->post('/api/cart/add', [CartController::class, 'add']);
$router->post('/api/cart/update', [CartController::class, 'update']);
$router->post('/api/cart/remove', [CartController::class, 'remove']);
$router->post('/api/cart/clear', [CartController::class, 'clear']);

require_once __DIR__ . '/admin.php';

$router->get('/tin-tuc/danh-muc/{slug}', [NewsCategoryController::class, 'index']);
$router->get('/tin-tuc/{slug}', [NewsDetailController::class, 'index']);
$router->get('/{slug}', [SlugController::class, 'resolve']);

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
