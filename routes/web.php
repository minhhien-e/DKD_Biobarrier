<?php

/** @var Container $container */
$router = $container->make(Router::class);

$router->get('/', [HomeController::class, 'index']);
$router->get('/gioi-thieu', [AboutController::class, 'index']);
$router->get('/san-pham', [ProductController::class, 'index']);
$router->get('/san-pham/{slug}', [ProductDetailController::class, 'index']);
$router->get('/cham-soc-da/{slug}', [ProductController::class, 'byCategory']);

// Form liên hệ & tư vấn phía User
$router->post('/dang-ky-nhan-tin', [LeadController::class, 'storeNewsletter']);
$router->post('/tu-van-san-pham', [LeadController::class, 'storeConsultation']);

require_once __DIR__ . '/admin.php';

$router->dispatch(
    $_SERVER['REQUEST_METHOD'] ?? 'GET',
    $_SERVER['REQUEST_URI'] ?? '/'
);
