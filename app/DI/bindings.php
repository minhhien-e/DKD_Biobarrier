<?php

// Autoloader cho toàn bộ class/interface trong thư mục app/
spl_autoload_register(function (string $class): void {
    $directories = [
        APP_PATH . '/Auth/Http/',
        APP_PATH . '/Auth/Services/',
        APP_PATH . '/Auth/Repositories/',
        APP_PATH . '/Auth/Models/',
        APP_PATH . '/Auth/Exceptions/',
        APP_PATH . '/Cart/Http/',
        APP_PATH . '/Cart/Services/',
        APP_PATH . '/Cart/Repositories/',
        APP_PATH . '/Cart/Models/',
        APP_PATH . '/Core/',
        APP_PATH . '/Core/Traits/',
        APP_PATH . '/Breadcrumb/',
        APP_PATH . '/DI/',
        APP_PATH . '/Controllers/Public/',
        APP_PATH . '/Controllers/Admin/',
        APP_PATH . '/Enums/',
        APP_PATH . '/Models/',
        APP_PATH . '/Services/',
        APP_PATH . '/Services/Content/',
        APP_PATH . '/Services/Seo/',
        APP_PATH . '/Services/SchemaBuilders/',
        APP_PATH . '/Services/Interfaces/',
        APP_PATH . '/Exceptions/',
        APP_PATH . '/Repositories/',
        APP_PATH . '/Repositories/Interfaces/',
        APP_PATH . '/Helpers/',
        APP_PATH . '/Promotion/',
        APP_PATH . '/Promotion/Models/',
        APP_PATH . '/Promotion/Conditions/',
        APP_PATH . '/Promotion/Strategies/',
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
require_once APP_PATH . '/Helpers/url.php';

$container = new Container();
$container->instance(Container::class, $container);
$container->singleton(Router::class, Router::class);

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
$container->singleton(CustomerRepository::class, CustomerRepository::class);
$container->singleton(CustomerAuthService::class, CustomerAuthService::class);
$container->singleton(CustomerSession::class, CustomerSession::class);
$container->singleton(CustomerRateLimiter::class, CustomerRateLimiter::class);
$container->singleton(ContentRepositoryInterface::class, ContentRepository::class);
$container->singleton(CategoryRepositoryInterface::class, CategoryRepository::class);
$container->singleton(ProductRepositoryInterface::class, ProductRepository::class);
$container->singleton(ReviewRepositoryInterface::class, ReviewRepository::class);
$container->singleton(NewsRepositoryInterface::class, NewsRepository::class);
$container->singleton(LanguageRepositoryInterface::class, LanguageRepository::class);

$container->singleton(LeadRepository::class, LeadRepository::class);
$container->singleton(LeadSubmissionRepositoryInterface::class, fn(Container $c) => $c->make(LeadRepository::class));
$container->singleton(AdminLeadRepositoryInterface::class, fn(Container $c) => $c->make(LeadRepository::class));
$container->singleton(AdminContentRepositoryInterface::class, ContentRepository::class);
$container->singleton(DashboardStatsProvider::class, PdoDashboardStatsProvider::class);
$container->singleton(AdminProductRepositoryInterface::class, ProductRepository::class);
$container->singleton(AdminCategoryRepositoryInterface::class, CategoryRepository::class);
$container->singleton(AdminNewsRepositoryInterface::class, NewsRepository::class);
$container->singleton(AdminReviewRepositoryInterface::class, ReviewRepository::class);
$container->singleton(CartRepositoryInterface::class, CartRepository::class);
$container->singleton(CartItemRepository::class, CartItemRepository::class);
$container->singleton(CartContextResolver::class, CartContextResolver::class);
$container->singleton(CartMergeService::class, CartMergeService::class);
$container->singleton(CustomerAuthenticationWorkflow::class, CustomerAuthenticationWorkflow::class);
$container->singleton(AttributeRepository::class, AttributeRepository::class);
$container->singleton(AttributeRegistry::class, AttributeRegistry::class);
$container->singleton(AttributeFactory::class, AttributeFactory::class);
$container->singleton(ProductVariantRepositoryInterface::class, ProductVariantRepository::class);
$container->singleton(OrderRepositoryInterface::class, OrderRepository::class);

// Services
$container->singleton(ImageUploader::class, UploadService::class);
$container->singleton(ContentServiceInterface::class, ContentService::class);
$container->singleton(CategoryServiceInterface::class, CategoryService::class);
$container->singleton(ProductServiceInterface::class, ProductService::class);
$container->singleton(CartServiceInterface::class, CartService::class);
$container->singleton(ProductVariantServiceInterface::class, ProductVariantService::class);
$container->singleton(OrderServiceInterface::class, OrderService::class);
$container->singleton(ReviewServiceInterface::class, ReviewService::class);
$container->singleton(NewsServiceInterface::class, NewsService::class);
$container->singleton(LayoutServiceInterface::class, LayoutService::class);
$container->singleton(LanguageService::class, LanguageService::class);
$container->singleton(ContentTranslations::class, ContentTranslations::class);
$container->singleton(GlobalSearchServiceInterface::class, GlobalSearchService::class);
$container->singleton(SearchProviderInterface::class, SearchProvider::class);
$container->singleton(SeoMetaRepositoryInterface::class, SeoMetaRepository::class);
$container->singleton(SeoMetaServiceInterface::class, SeoMetaService::class);
$container->singleton(SeoSchemaRepository::class, SeoSchemaRepository::class);
$container->singleton(Translator::class, Translator::class);
$container->singleton(BreadcrumbService::class, BreadcrumbService::class);
$container->singleton(SeoSchemaService::class, function (Container $container): SeoSchemaService {
    $builders = [];
    foreach ([SchemaProductBuilder::class, SchemaNewsBuilder::class, SchemaPageBuilder::class] as $builderClass) {
        $builder = $container->make($builderClass);
        $builders[$builder->getType()->value] = $builder;
    }

    $builders[SeoSchemaType::Category->value] = new SchemaCategoryBuilder();
    $builders[SeoSchemaType::NewsCategory->value] = new SchemaCategoryBuilder(SeoSchemaType::NewsCategory);

    return new SeoSchemaService($container->make(SeoSchemaRepository::class), $builders);
});

// Promotion Engine (Strategy Pattern + Condition Evaluator)
$container->singleton(PromotionRepositoryInterface::class, PdoPromotionRepository::class);
$container->singleton(ProrationAllocator::class, ProrationAllocator::class);
$container->singleton(ConditionResolver::class, function (): ConditionResolver {
    return new ConditionResolver([
        new MinimumOrderAmountCondition(),
        new ProductCondition(),
        new CategoryCondition(),
        new CustomerCondition(),
        new UsageLimitCondition(),
        new TimeCondition(),
        new QuantityCondition(),
    ]);
});
$container->singleton(ConditionEvaluator::class, ConditionEvaluator::class);
$container->singleton(VoucherStrategyResolver::class, function (Container $c): VoucherStrategyResolver {
    $allocator = $c->make(ProrationAllocator::class);
    return new VoucherStrategyResolver([
        new PercentageDiscountStrategy($allocator),
        new FixedAmountDiscountStrategy($allocator),
        new FreeShippingStrategy(),
        new BuyXGetYStrategy(),
        new ProductDiscountStrategy($allocator),
    ]);
});
$container->singleton(PromotionEngine::class, PromotionEngine::class);
$container->singleton(PromotionRedemptionService::class, PromotionRedemptionService::class);
$container->singleton(PromotionDisplayHelper::class, PromotionDisplayHelper::class);

RequestLanguage::configure($container->make(LanguageService::class));
Translator::configure($container->make(Translator::class));

return $container;
