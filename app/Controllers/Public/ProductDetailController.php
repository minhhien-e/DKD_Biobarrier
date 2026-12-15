<?php

class ProductDetailController extends BaseController
{
    private ProductServiceInterface $productService;
    private NewsServiceInterface $newsService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ProductServiceInterface $productService,
        NewsServiceInterface $newsService,
        private ReviewServiceInterface $reviewService,
        private ProductVariantServiceInterface $variantService,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
        $this->productService = $productService;
        $this->newsService = $newsService;
    }

    public function index(Product $product): void
    {
        $this->reviewService->loadProductReviews($product);
        $variants = $product->groupId !== null
            ? $this->variantService->getVariantsByProductGroup((int) $product->groupId, $product->languageCode, onlyActive: true)
            : [];

        $this->render('product_detail.php', [
            'product' => $product,
            'variants' => $variants,
            'latestNews' => $this->newsService->getLatestNews(4, $product->languageCode),
            'relatedProducts' => $this->productService->getRelatedProducts($product, 3),
        ], schemaEntity: $product, schemaType: SeoSchemaType::Product);
    }
}
