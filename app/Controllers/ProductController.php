<?php

class ProductController extends BaseController
{
    private ProductServiceInterface $productService;
    private CategoryServiceInterface $categoryService;
    private ReviewServiceInterface $reviewService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ProductServiceInterface $productService,
        CategoryServiceInterface $categoryService,
        ReviewServiceInterface $reviewService
    ) {
        parent::__construct($layoutService);
        $this->productService = $productService;
        $this->categoryService = $categoryService;
        $this->reviewService = $reviewService;
    }

    public function index(): void
    {
        $products = $this->productService->getAllProducts();
        $query = trim((string) ($_GET['search'] ?? ''));
        if ($query !== '') {
            $needle = mb_strtolower($query, 'UTF-8');
            $products = array_values(array_filter($products, static function (Product $product) use ($needle): bool {
                return str_contains(mb_strtolower($product->name, 'UTF-8'), $needle)
                    || str_contains(mb_strtolower($product->shortDescription, 'UTF-8'), $needle);
            }));
        }

        $this->render('products.php', [
            'structuredData' => [
                '@context' => 'https://schema.org', '@type' => 'CollectionPage',
                'name' => 'Sản phẩm ' . APP_NAME, 'url' => APP_URL . '/san-pham',
            ],
            'pageTitle' => 'Tất cả sản phẩm - ' . APP_NAME,
            'metaDescription' => 'Khám phá các sản phẩm chăm sóc da của ' . APP_NAME . '.',
            'heading' => 'Tất cả sản phẩm',
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm'],
            ],
            'products' => $products,
            'reviews' => $this->reviewService->getReviews(4),
        ]);
    }

    public function byCategory(string $slug): void
    {
        $category = $this->categoryService->getCategoryBySlug($slug);

        $this->render('products.php', [
            'structuredData' => [
                '@context' => 'https://schema.org', '@type' => 'CollectionPage',
                'name' => $category->name, 'url' => APP_URL . '/cham-soc-da/' . $category->slug,
                'about' => ['@type' => 'Thing', 'name' => $category->name],
                'mainEntity' => [
                    '@type' => 'ItemList',
                    'itemListElement' => array_values(array_map(static fn(Product $product, int $index): array => [
                        '@type' => 'ListItem', 'position' => $index + 1,
                        'url' => $product->getUrl(), 'name' => $product->name,
                    ], $category->products, array_keys($category->products))),
                ],
            ],
            'pageTitle' => $category->name . ' - ' . APP_NAME,
            'metaDescription' => 'Sản phẩm chăm sóc da thuộc nhóm ' . $category->name . ' của ' . APP_NAME . '.',
            'heading' => $category->name,
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm', 'url' => APP_URL . '/san-pham'],
                ['name' => $category->name],
            ],
            'products' => $category->products,
            'reviews' => $this->reviewService->getReviews(4),
        ]);
    }
}
