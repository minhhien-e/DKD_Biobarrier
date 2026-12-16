<?php
// ========================================
// 1. ROOT PATH - Đường dẫn vật lý
// ========================================

define('ROOT_PATH', dirname(__DIR__));

define('APP_PATH', ROOT_PATH . '/app');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('VIEWS_PATH', ROOT_PATH . '/views');
define('ROUTES_PATH', ROOT_PATH . '/routes');

define('STORAGE_PATH', ROOT_PATH . '/storage');
define('LOG_PATH', STORAGE_PATH . '/logs');
define('CACHE_PATH', STORAGE_PATH . '/cache');

define('PUBLIC_PATH', ROOT_PATH);
define('ASSETS_PATH', PUBLIC_PATH . '/assets');

define('CSS_PATH', ASSETS_PATH . '/css');
define('JS_PATH', ASSETS_PATH . '/js');
define('IMAGES_PATH', ASSETS_PATH . '/images');
define('UPLOAD_PATH', ASSETS_PATH . '/uploads');

// ========================================
// 2. APP URL - Địa chỉ website
// ========================================

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? '';
$baseDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
$detectedUrl = $host !== '' ? $scheme . '://' . $host . ($baseDir !== '/' ? $baseDir : '') : 'https://dkdbiobarrier.com';

define(
    'APP_URL',
    rtrim(getenv('APP_URL') ?: $detectedUrl, '/')
);

define('ASSETS_URL', APP_URL . '/assets');

define('CSS_URL', ASSETS_URL . '/css');
define('JS_URL', ASSETS_URL . '/js');
define('IMAGES_URL', ASSETS_URL . '/images');
define('UPLOAD_URL', ASSETS_URL . '/uploads');

// ========================================
// 2.1 CẤU HÌNH UPLOAD ẢNH
// ========================================

$uploadExtensions = getenv('UPLOAD_ALLOWED_EXTENSIONS');
$uploadExtensions = $uploadExtensions !== false && trim($uploadExtensions) !== ''
    ? array_values(array_filter(array_map(
        static fn(string $extension): string => strtolower(trim($extension)),
        explode(',', $uploadExtensions)
    )))
    : ['jpg', 'jpeg', 'png', 'webp', 'gif'];

$imageMimeTypes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp', 'gif' => 'image/gif'];
define('UPLOAD_IMAGE_TYPES', array_intersect_key($imageMimeTypes, array_flip($uploadExtensions)));
define('UPLOAD_MAX_BYTES', max(1, (int) (getenv('UPLOAD_MAX_BYTES') ?: 5 * 1024 * 1024)));

// ========================================
// 3. THÔNG TIN ỨNG DỤNG
// ========================================

define('APP_NAME', 'DKD Biobarrier');
$shippingConfig = require CONFIG_PATH . '/shipping.php';
$shippingOverride = getenv('SHIPPING_FEE_VND');
define('SHIPPING_FEE_VND', max(0, (int)($shippingOverride !== false && $shippingOverride !== '' ? $shippingOverride : $shippingConfig['fee_vnd'])));
define('HOME_PAGE_KEY', 'home');
define('APP_TIMEZONE', 'Asia/Ho_Chi_Minh');

date_default_timezone_set(APP_TIMEZONE);


// ========================================
// 4. CẤU HÌNH DATABASE (MySQL / PDO)
// ========================================

define('DB_HOST', getenv('DB_HOST') ?: '127.0.0.1');
define('DB_PORT', getenv('DB_PORT') ?: '3306');
define('DB_NAME', getenv('DB_NAME') ?: 'dkd_biobarrier');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_CHARSET', getenv('DB_CHARSET') ?: 'utf8mb4');
