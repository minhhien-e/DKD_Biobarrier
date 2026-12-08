<?php

// Autoloader cho toàn bộ class/interface trong thư mục app/
spl_autoload_register(function (string $class): void {
    $directories = [
        APP_PATH . '/Core/',
        APP_PATH . '/Core/Traits/',
        APP_PATH . '/DI/',
        APP_PATH . '/Controllers/',
        APP_PATH . '/Models/',
        APP_PATH . '/Services/',
        APP_PATH . '/Services/Interfaces/',
        APP_PATH . '/Repositories/',
        APP_PATH . '/Repositories/Interfaces/',
        APP_PATH . '/Helpers/',
    ];

    foreach ($directories as $dir) {
        $file = $dir . $class . '.php';
        if (is_file($file)) {
            require_once $file;
            return;
        }
    }
});

require_once APP_PATH . '/Helpers/view.php';

$container = new Container();

// ========================================
// ĐĂNG KÝ DEPENDENCIES (Interface -> Class)
// ========================================

// Database (PDO Singleton)
$container->singleton(PDO::class, function (): PDO {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=%s',
        DB_HOST,
        DB_PORT,
        DB_NAME,
        DB_CHARSET
    );

    return new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
});

// Repositories
$container->singleton(ContentRepositoryInterface::class, ContentRepository::class);
$container->singleton(CategoryRepositoryInterface::class, CategoryRepository::class);
$container->singleton(ProductRepositoryInterface::class, ProductRepository::class);
$container->singleton(ReviewRepositoryInterface::class, ReviewRepository::class);
$container->singleton(NewsRepositoryInterface::class, NewsRepository::class);

// Services
$container->singleton(ContentServiceInterface::class, ContentService::class);
$container->singleton(CategoryServiceInterface::class, CategoryService::class);
$container->singleton(ProductServiceInterface::class, ProductService::class);
$container->singleton(ReviewServiceInterface::class, ReviewService::class);
$container->singleton(NewsServiceInterface::class, NewsService::class);
$container->singleton(LayoutServiceInterface::class, LayoutService::class);

return $container;
