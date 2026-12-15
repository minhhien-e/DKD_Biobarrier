<?php

class ProductController extends BaseController
{
    private ProductServiceInterface $productService;
    private CategoryServiceInterface $categoryService;
    private ReviewServiceInterface $reviewService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ProductServiceInterface $productService,
        CategoryServiceInterface $categoryService,
        ReviewServiceInterface $reviewService,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
        $this->productService = $productService;
        $this->categoryService = $categoryService;
        $this->reviewService = $reviewService;
    }

    public function index(): void
    {
        $query = $_GET['search'] ?? '';
        $products = $this->productService->searchCatalog(is_string($query) ? trim($query) : '', RequestLanguage::current());

        $this->render('products.php', [
            'heading' => Translator::translate('product.catalog.title'),
            'products' => $products,
            'reviews' => $this->reviewService->getReviews(4),
        ], pageKey: 'san-pham');
    }

    public function byCategory(Category $category): void
    {
        $this->categoryService->loadCategoryContents($category);

        $products = $category->products;
        $activeCategoryId = null;
        $requestedCat = filter_var($_GET['cat'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if (is_int($requestedCat) && $category->children !== []) {
            foreach ($category->children as $child) {
                if ($child->id === $requestedCat) {
                    $activeCategoryId = $child->id;
                    $allowedIds = $child->getSubtreeIds();
                    $products = array_values(array_filter(
                        $category->products,
                        static fn(Product $product): bool => array_intersect($product->categoryIds, $allowedIds) !== []
                    ));
                    break;
                }
            }
        }

        $this->render('products.php', [
            'heading' => $category->name,
            'subcategories' => $category->children,
            'parentCategoryUrl' => entity_url($category),
            'activeCategoryId' => $activeCategoryId,
            'products' => $products,
            'reviews' => $this->reviewService->getReviews(4),
        ], schemaEntity: $category, schemaType: SeoSchemaType::Category);
    }
}
