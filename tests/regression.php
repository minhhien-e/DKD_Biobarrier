<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require dirname(__DIR__) . '/config/config.php';
$container = require APP_PATH . '/DI/bindings.php';
$pdo = $container->make(PDO::class);
ini_set('session.save_path', sys_get_temp_dir());
session_start();

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function page(Router $router, string $url, array $query = []): array
{
    $_GET = $query;
    $_SERVER['REQUEST_URI'] = $url;
    http_response_code(200);
    ob_start();
    try {
        $router->dispatch('GET', $url);
        return [http_response_code(), ob_get_contents()];
    } finally {
        ob_end_clean();
    }
}

class RegressionRedirect extends RuntimeException
{
}

class RegressionMetadataController extends AdminSeoMetaController
{
    protected function redirect(string $path): void
    {
        throw new RegressionRedirect($path);
    }
}

ob_start();
try {
    require ROUTES_PATH . '/web.php';
} finally {
    ob_end_clean();
}

$pdo->beginTransaction();
try {
    $token = 'regression-' . bin2hex(random_bytes(6));
    $catalog = $container->make(ProductRepositoryInterface::class);
    $categories = $container->make(CategoryRepositoryInterface::class);
    $newsCategories = $container->make(NewsCategoryRepository::class);
    $categoryAdmin = $container->make(AdminCategoryService::class);
    $productAdmin = $container->make(AdminProductService::class);
    $newsAdmin = $container->make(AdminNewsService::class);
    $reviewAdmin = $container->make(AdminReviewService::class);
    $news = $container->make(NewsRepositoryInterface::class);
    $schema = $container->make(SeoSchemaService::class);
    $metadata = $container->make(SeoMetaServiceInterface::class);

    $categoryAdmin->saveForm(['name' => 'Danh mục ' . $token], []);
    $root = $categories->findBySlug('danh-muc-' . $token);
    check($root?->id !== null, 'Vietnamese category slug');
    $categoryAdmin->saveForm(['name' => $token . '-child', 'parent_id' => $root->id], []);
    $child = $categories->findBySlug($token . '-child');
    $categoryAdmin->saveForm(['name' => $token . '-leaf', 'parent_id' => $child->id], []);
    $leaf = $categories->findBySlug($token . '-leaf');
    $roots = $container->make(CategoryServiceInterface::class)->getRootCategoryTree();
    check($roots[$root->id]->getSubtreeIds() === [$root->id, $child->id, $leaf->id], 'Three levels of categories');
    try {
        $categoryAdmin->saveForm(['name' => $root->name, 'parent_id' => $leaf->id], [], $root->id);
        throw new RuntimeException('Expected cycle rejection');
    } catch (ValidationException $expected) {
        check(isset($expected->toProblemDetails()['errors']['parent_id']), 'Parent field validation');
    }
    $categoryAdmin->saveForm(['name' => $root->name], [], newsCategory: true);
    $newsRoot = $newsCategories->findBySlug($root->slug);
    check($newsRoot !== null, 'Independent news category slugs');

    $productForm = [
        'name' => 'Kem Đỏ ' . $token,
        'slug' => $token . '-product',
        'category_id' => $leaf->id,
        'short_description' => 'Mô tả ' . $token . ' 20%',
        'description' => '<p>Đoạn mô tả <strong>có định dạng</strong>.</p>',
        'price' => 0,
    ];
    $productAdmin->saveForm($productForm, []);
    $product = $catalog->findBySlug($productForm['slug']);
    check($product !== null && $product->categoryId === $leaf->id, 'Product category assignment');
    check(($catalog->searchCatalog('KEM ĐỎ ' . $token)[0]->id ?? null) === $product->id, 'Case-insensitive catalog search');
    check($catalog->searchCatalog('Kem Do ' . $token) === [], 'Accent-sensitive catalog search');
    check(($catalog->searchCatalog($token . ' 20%')[0]->id ?? null) === $product->id, 'Percent is literal in SQL search');
    $global = $container->make(GlobalSearchServiceInterface::class)->search(strtoupper($token));
    check(count($global['products']) === 1 && count($global['categories']) === 3, 'Global search with native PDO prepares');
    $adminProducts = $container->make(AdminProductRepositoryInterface::class);
    check(($adminProducts->search('KEM ĐỎ ' . strtoupper($token), [$leaf->id])[0]->id ?? null) === $product->id,
        'Admin LIKE ignores case and keeps category filters');
    $binarySearch = $pdo->prepare('SELECT ' . SqlLike::match('CAST(? AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_bin'));
    $binarySearch->execute(['Nguyễn Thị Mai', SqlLike::contains('NGUYỄN THỊ')]);
    check((int) $binarySearch->fetchColumn() === 1, 'Search ignores case even with binary source collation');
    $leads = $container->make(LeadSubmissionRepositoryInterface::class);
    $leadId = $leads->create([
        'fullname' => 'Khách hàng ' . $token, 'phone' => '0900000000', 'email' => '', 'description' => '',
    ]);
    $adminLeads = $container->make(AdminLeadRepositoryInterface::class);
    check((int) ($adminLeads->findAll('KHÁCH HÀNG ' . strtoupper($token))[0]['id'] ?? 0) === $leadId,
        'Contact search ignores case');
    $content = $container->make(AdminContentRepositoryInterface::class);
    $content->upsert($token, ['title' => $token]);
    check(($content->findAllRaw('TÊN MỤC ' . strtoupper($token), [$token => 'Tên mục ' . $token])[0]['section_key'] ?? null) === $token,
        'Content search ignores case in configured labels');

    $newsAdmin->saveForm([
        'title' => $token . '-article',
        'content' => '<p>Nội dung <em>bài viết</em>.</p>',
        'published_at' => '22 tháng 11, 2025',
        'category_id' => $newsRoot->id,
    ], []);
    $article = $news->findBySlug($token . '-article');
    [$status, $html] = page($router, '/tin-tuc/' . $article->slug);
    check($status === 200 && str_contains($html, 'Nội dung <em>bài viết</em>'), 'News route renders rich text');
    check(str_contains($html, '"datePublished":"2025-11-22"'), 'Legacy publication date in JSON-LD');
    check(str_contains($html, entity_url($article)), 'Canonical news route');
    check(str_contains($html, entity_url($newsRoot)), 'Article links to its news category');
    $newsCategoryKey = (string) $newsRoot->id;
    $newsCategoryType = SeoSchemaType::NewsCategory;
    $newsCategoryPath = '/tin-tuc/danh-muc/' . $newsRoot->slug;
    $newsCategoryMeta = $metadata->findForTarget($newsCategoryType, $newsCategoryKey, entity: $newsRoot);
    check($newsCategoryMeta?->isGenerated && $newsCategoryMeta->canonicalUrl === entity_url($newsRoot),
        'News category gets its own generated metadata even when its slug matches a product category');
    $metadata->saveForTarget($newsCategoryType, $newsCategoryKey, [
        'title' => 'Tin tức ' . $token, 'description' => 'Mô tả tin tức ' . $token, 'is_active' => '1',
    ]);
    [$status, $categoryHtml] = page($router, $newsCategoryPath);
    check($status === 200 && str_contains($categoryHtml, '<title>Tin tức ' . $token . '</title>')
        && str_contains($categoryHtml, entity_url($article)) && str_contains($categoryHtml, '"CollectionPage"'),
        'News category renders custom metadata, article links and generated schema');
    [$status, $categoryEditor] = page($router, '/admin/news-categories/edit/' . $newsCategoryKey);
    check($status === 200 && str_contains($categoryEditor, '/admin/seo-schema/entity/news_category/' . $newsCategoryKey . '/metadata'),
        'News category edit form includes the SEO editor');
    [$status, $categoryInspection] = page($router, '/admin/seo/check', ['type' => 'news_category', 'key' => $newsCategoryKey]);
    check($status === 200 && str_contains($categoryInspection, 'Mô tả tin tức ' . $token), 'SEO inspection opens the news category route');
    check(page($router, '/' . $article->slug)[0] === 301, 'Legacy news slug redirect');
    [$searchStatus, $searchHtml] = page($router, '/san-pham', ['search' => 'KEM ĐỎ ' . strtoupper($token)]);
    check($searchStatus === 200 && str_contains($searchHtml, $product->name), 'Product list route ignores case');

    $reviewAdmin->saveForm(['author' => 'Khách kiểm thử', 'content' => 'Nhận xét', 'rating' => 4, 'product_id' => $product->id], []);
    $product->reviews = $container->make(ReviewServiceInterface::class)->getProductReviews($product->id);
    $key = (string) $product->id;
    check($schema->build(SeoSchemaType::Product, $product)['aggregateRating']['reviewCount'] === 1, 'Review in generated schema');
    check($schema->saveForTarget(SeoSchemaType::Product, $key, '{"name":"Custom"}'), 'Save schema override');
    check($schema->forTarget(SeoSchemaType::Product, $key, $product) === '{"name":"Custom"}', 'Custom schema precedence');
    check($schema->useGeneratedForTarget(SeoSchemaType::Product, $key), 'Restore automatic schema');
    check(str_contains($schema->forTarget(SeoSchemaType::Product, $key, $product), '"ratingValue":4'), 'Generated schema follows reviews');

    $productForm['slug'] .= '-renamed';
    $productAdmin->saveForm($productForm, [], $product->id);
    $product = $catalog->findById($product->id);
    $auto = $metadata->findForTarget(SeoSchemaType::Product, $key, entity: $product);
    check($auto->isGenerated && $auto->canonicalUrl === entity_url($product), 'Generated canonical follows slug updates');
    $metadata->saveForTarget(SeoSchemaType::Product, $key, ['canonical_url' => '/san-pham', 'is_active' => '1']);
    $custom = $metadata->findForTarget(SeoSchemaType::Product, $key, entity: $product);
    check(!$custom->isGenerated && $custom->canonicalUrl === '/san-pham', 'Manual canonical persists');

    $metadata->saveForTarget(SeoSchemaType::Product, $key, [
        'title' => 'Tiêu đề đã lưu ' . $token, 'robots' => 'noindex,follow', 'is_active' => '1',
    ]);
    $filter = ['q' => strtoupper($token), 'type' => 'product', 'issue' => 'noindex'];
    [$status, $overview] = page($router, '/admin/seo', $filter);
    check($status === 200 && str_contains($overview, 'Đang đặt noindex') && str_contains($overview, 'seo_context=')
        && !str_contains($overview, $article->slug), 'SEO overview filters and preserves context');
    $context = http_build_query(SeoAdminQuery::filters($filter));
    [$status, $editor] = page($router, '/admin/products/edit/' . $key, ['seo_context' => $context]);
    check($status === 200 && str_contains($editor, 'data-seo-preview') && str_contains($editor, 'name="seo_context"')
        && str_contains($editor, 'Tiêu đề đã lưu ' . $token), 'SEO editor shows effective metadata');
    $editorDom = new DOMDocument();
    $editorDom->loadHTML($editor, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $editorFields = new DOMXPath($editorDom);
    check($editorFields->evaluate('count(//fieldset[@id="seo-open-graph"]//*[@name="og_title" or @name="og_description" or @name="og_image"])') === 3.0,
        'Open Graph title, description and image are grouped together');
    [$status, $inspection] = page($router, '/admin/seo/check', ['type' => 'product', 'key' => $key, 'seo_context' => $context]);
    check($status === 200 && str_contains($inspection, 'Tiêu đề đã lưu ' . $token)
        && str_contains($inspection, 'noindex,follow'), 'SEO inspection reads the rendered HTML');
    check(page($router, '/admin/seo/check', ['type' => 'page', 'key' => 'unknown'])[0] === 404,
        'SEO inspection accepts known targets');
    [$status, $sitemap] = page($router, '/sitemap.xml');
    check($status === 200 && str_contains($sitemap, entity_url($article)) && !str_contains($sitemap, entity_url($product)),
        'Sitemap includes article and excludes noindex product');
    check(str_contains($sitemap, entity_url($newsRoot)), 'Sitemap includes news category');
    check(str_contains(page($router, '/robots.txt')[1], 'Sitemap: ' . APP_URL . '/sitemap.xml'), 'Robots advertises sitemap');
    $metadataController = $container->make(RegressionMetadataController::class);
    $editRedirect = SeoAdminQuery::editorPath('/admin/products/edit/' . $key, $context, 'seo-metadata');
    foreach (['canonical URL sai' => 'Bản nháp test ' . $token, '' => 'Bản mới đã lưu ' . $token] as $canonical => $title) {
        $_POST = [
            '_csrf' => $_SESSION['_csrf_token'], 'title' => $title, 'canonical_url' => $canonical,
            'robots' => 'noindex,follow', 'is_active' => '1', 'seo_context' => $context,
        ];
        try {
            $metadataController->updateEntity('product', $key);
            throw new RuntimeException('Expected metadata redirect');
        } catch (RegressionRedirect $redirect) {
            check($redirect->getMessage() === $editRedirect, 'Metadata save keeps filter context and tab');
        }
        [$status, $editor] = page($router, '/admin/products/edit/' . $key, ['seo_context' => $context]);
        check($status === 200 && str_contains($editor, $title), 'Metadata editor preserves submitted values');
        if ($canonical !== '') {
            check(str_contains($editor, 'aria-invalid="true"') && str_contains($editor, 'Tiêu đề đã lưu ' . $token),
                'Validation leaves saved metadata intact');
        }
    }

    $schema->saveForTarget(SeoSchemaType::Product, $key, '{"name":"Custom"}');
    check($container->make(AdminBatchDeleteService::class)->delete('products', [$product->id]) === 1, 'Shared delete handles one item');
    check($metadata->findForTarget(SeoSchemaType::Product, $key) === null
        && $schema->findForTarget(SeoSchemaType::Product, $key) === null, 'Delete removes associated SEO');
    $schema->saveForTarget($newsCategoryType, $newsCategoryKey, '{"name":"Custom news category"}');
    check($container->make(AdminBatchDeleteService::class)->delete('news_categories', [$newsRoot->id]) === 1
        && $metadata->findForTarget($newsCategoryType, $newsCategoryKey) === null
        && $schema->findForTarget($newsCategoryType, $newsCategoryKey) === null, 'Delete removes news category SEO');
} finally {
    $pdo->rollBack();
    session_destroy();
}

echo "OK: categories, search, news URLs, legacy dates, reviews and SEO lifecycle.\n";
