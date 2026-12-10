<?php

class ProductDetailController extends BaseController
{
    private ProductServiceInterface $productService;
    private NewsServiceInterface $newsService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ProductServiceInterface $productService,
        NewsServiceInterface $newsService
    ) {
        parent::__construct($layoutService);
        $this->productService = $productService;
        $this->newsService = $newsService;
    }

    public function index(string $slug): void
    {
        $product = $this->productService->getProductBySlug($slug);

        $this->render('product_detail.php', [
            'pageTitle' => $product->name . ' - ' . APP_NAME,
            'metaDescription' => $product->shortDescription !== ''
                ? $product->shortDescription
                : 'Thông tin chi tiết sản phẩm ' . $product->name . ' của ' . APP_NAME . '.',
            'ogImage' => $product->image,
            'structuredData' => [
                '@context' => 'https://schema.org',
                '@type' => 'Product',
                'name' => $product->name,
                'description' => $product->shortDescription !== '' ? $product->shortDescription : $product->getDescriptionText(),
                'image' => [$product->image],
                'url' => $product->getUrl(),
                'brand' => [
                    '@type' => 'Brand',
                    'name' => APP_NAME,
                ],
                'category' => $product->categoryName,
                'sku' => $product->slug,
                'offers' => [
                    '@type' => 'Offer',
                    'priceCurrency' => 'VND',
                    'price' => number_format($product->price, 0, '.', ''),
                    'availability' => 'https://schema.org/InStock',
                    'url' => $product->getUrl(),
                ],
            ],
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Sản phẩm', 'url' => APP_URL . '/san-pham'],
                ['name' => $product->name],
            ],
            'product' => $product,
            'latestNews' => $this->newsService->getLatestNews(4),
            'relatedProducts' => $this->productService->getRelatedProducts($product, 3),
        ]);
    }
}
