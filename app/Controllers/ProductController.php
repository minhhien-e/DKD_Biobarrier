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

        $this->render('products.php', [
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
        if ($category === null) {
            $this->renderNotFound('Không tìm thấy danh mục sản phẩm.');
            return;
        }

        $this->render('products.php', [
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
