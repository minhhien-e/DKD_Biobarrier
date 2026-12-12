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

function checkBreadcrumbs(Router $router, string $path, array $expected, ?string $navigationLabel = null): void
{
    [$status, $html] = page($router, $path);
    check($status === 200, 'Breadcrumb page loads: ' . $path);
    $document = new DOMDocument();
    $document->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    $htmlNames = [];
    $htmlUrls = [];
    foreach ($xpath->query('//li[contains(@class, "breadcrumb-item")]/*[self::a or @aria-current="page"]') as $item) {
        $htmlNames[] = trim($item->textContent);
        if ($item->hasAttribute('href')) {
            $htmlUrls[] = $item->getAttribute('href');
        }
    }
    $nodes = json_decode($xpath->evaluate('string(//head/script[@type="application/ld+json"])'), true, flags: JSON_THROW_ON_ERROR);
    $nodes = array_is_list($nodes) ? $nodes : [$nodes];
    $lists = array_values(array_filter($nodes, static fn(array $node): bool => ($node['@type'] ?? null) === 'BreadcrumbList'));
    if ($expected === []) {
        check($htmlNames === [] && $lists === [], 'No breadcrumbs on ' . $path);
        return;
    }
    if ($navigationLabel !== null) {
        $label = $xpath->evaluate('string(//nav[.//li[contains(@class, "breadcrumb-item")]]/@aria-label)');
        check($label === $navigationLabel, 'Localized breadcrumb navigation label: ' . $path);
    }
    check(count($lists) === 1, 'Exactly one BreadcrumbList: ' . $path);
    $items = $lists[0]['itemListElement'];
    check(array_column($items, 'name') === $htmlNames && $htmlNames === array_column($expected, 0),
        'Breadcrumb names match HTML and locale: ' . $path);
    check(array_column($items, 'position') === range(1, count($expected))
        && array_column($items, 'item') === array_column($expected, 1)
        && $htmlUrls === array_slice(array_column($expected, 1), 0, -1),
        'Breadcrumb order and URLs match HTML and schema: ' . $path);
}

class RegressionRedirect extends RuntimeException
{
}

class RegressionProductDetailController extends ProductDetailController
{
    public function index(Product $product): void
    {
        throw new NotFoundException('Render product', $product->id);
    }
}

class RegressionMetadataController extends AdminSeoMetaController
{
    protected function redirect(string $path): void
    {
        throw new RegressionRedirect($path);
    }
}

$pdo->beginTransaction();
try {
    $pdo->exec("INSERT INTO languages (code, name, locale) VALUES ('fr', 'Français', 'fr_FR')");
    ob_start();
    try {
        require ROUTES_PATH . '/web.php';
    } finally {
        ob_end_clean();
    }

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

    $translator = $container->make(Translator::class);
    check($translator->get('contact.name.label', code: 'en') === 'Full name', 'Translator resolves nested keys');
    check($translator->get('contact.name.label', code: 'fr') === 'Họ và tên', 'Missing language files fall back to Vietnamese');
    check($translator->get('contact.name.label', code: '../en') === 'Họ và tên', 'Malformed language code cannot select a file');
    check($translator->get('../config.secret', code: 'vi') === '../config.secret', 'Malformed group cannot select a file');
    check($translator->get('contact.missing', code: 'ja') === 'contact.missing', 'A missing key is returned unchanged');
    check($translator->get('common.map_title', ['name' => 'DKD'], 'en') === 'Map for DKD', 'Translation parameters interpolate');
    foreach ([
        'vi' => ['Tìm sản phẩm...', 'ĐĂNG KÝ NHẬN TIN', 'Giá trị cốt lõi', 'Tất cả sản phẩm', 'Không tìm thấy trang'],
        'en' => ['Search for products…', 'SUBSCRIBE TO OUR NEWSLETTER', 'Core values', 'All products', 'Page not found'],
        'ja' => ['商品を検索…', 'ニュースレター登録', '私たちの価値観', 'すべての商品', 'ページが見つかりません'],
    ] as $code => [$search, $newsletter, $about, $catalogHeading, $errorTitle]) {
        [$status, $pageHtml] = page($router, '/' . $code . '/');
        check($status === 200 && str_contains($pageHtml, $search) && str_contains($pageHtml, $newsletter),
            'Localizes navigation and newsletter on ' . $code);
        [$status, $pageHtml] = page($router, '/' . $code . '/gioi-thieu');
        check($status === 200 && str_contains($pageHtml, $about), 'Localizes About on ' . $code);
        [$status, $pageHtml] = page($router, '/' . $code . '/san-pham');
        check($status === 200 && str_contains($pageHtml, $catalogHeading), 'Localizes catalog on ' . $code);
        [$status, $pageHtml] = page($router, '/' . $code . '/missing-i18n-page');
        check($status === 404 && str_contains($pageHtml, $errorTitle), 'Localizes 404 on ' . $code);
    }

    $categoryAdmin->saveForm(['name' => 'Danh mục ' . $token], []);
    $root = $categories->findBySlug('danh-muc-' . $token);
    check($root?->id !== null && $root->languageCode === 'vi', 'Vietnamese category slug and default language');
    [$status, $french] = page($router, '/fr/san-pham');
    check($status === 200 && str_contains($french, '<html lang="fr-FR">')
        && str_contains($french, 'aria-label="Français"') && str_contains($french, APP_URL . '/fr/san-pham'),
        'A database language is available in routing and the switcher');
    try {
        $categoryAdmin->saveForm(['name' => $root->name, 'language_code' => 'xx'], [], $root->id);
        throw new RuntimeException('Unknown language must fail service validation');
    } catch (ValidationException $exception) {
        check(isset($exception->errors()['language_code']), 'Unknown language is reported on the language field');
    }
    $categoryWriter = $container->make(AdminCategoryRepositoryInterface::class);
    foreach ([
        fn() => $categoryWriter->create(['name' => 'Invalid language', 'slug' => 'invalid-lang-' . $token, 'description' => '', 'language_code' => 'xx']),
        fn() => $categoryWriter->update($root->id, ['language_code' => 'xx']),
    ] as $invalidWrite) {
        try {
            $invalidWrite();
            throw new RuntimeException('Unknown language must fail the foreign key');
        } catch (PDOException $exception) {
            check((int) ($exception->errorInfo[1] ?? 0) === 1452, 'Foreign key rejects unknown content language');
        }
    }
    $categoryAdmin->saveForm(['name' => $token . '-child', 'parent_id' => $root->id], []);
    $child = $categories->findBySlug($token . '-child');
    $categoryAdmin->saveForm(['name' => $token . '-leaf', 'parent_id' => $child->id], []);
    $leaf = $categories->findBySlug($token . '-leaf');
    $englishName = 'English category ' . $token;
    $categoryAdmin->saveForm([
        'name' => $englishName,
        'slug' => $root->slug,
        'description' => '',
        'language_code' => 'en',
        'translation_of' => $root->id,
    ], []);
    $englishId = $categories->findBySlug($root->slug, 'en')?->id;
    check($englishId !== null && $englishId !== $root->id
        && $categories->findById($englishId)?->groupId === $root->groupId, 'Admin explicitly links a category translation');
    $categoryAdmin->saveForm(['name' => $englishName, 'slug' => $root->slug], [], $englishId);
    check($categories->findById($englishId)?->languageCode === 'en', 'Editing preserves the existing language');
    $categoryPath = '/' . $root->slug;
    check($categories->findBySlug($root->slug, 'en')?->id === $englishId, 'Slug lookup is scoped by language');
    check($categories->findBySlug($child->slug, 'en') === null, 'Slug lookup does not fall back to Vietnamese');
    $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'vi-VN, en;q=0.4';
    $_COOKIE['language'] = 'vn';
    [$status, $englishHtml] = page($router, '/en' . $categoryPath . '?language=vn', ['language' => 'vn']);
    check($status === 200 && str_contains($englishHtml, '<html lang="en-US">')
        && str_contains($englishHtml, $englishName) && !str_contains($englishHtml, $child->name)
        && str_contains($englishHtml, APP_URL . '/vi' . $categoryPath)
        && str_contains($englishHtml, APP_URL . '/en/san-pham')
        && !str_contains($englishHtml, '?language='),
        'English prefix controls the category, layout and links despite other language inputs');
    [$status, $vietnameseHtml] = page($router, '/vi' . $categoryPath);
    check($status === 200 && str_contains($vietnameseHtml, '<html lang="vi-VN">')
        && str_contains($vietnameseHtml, $child->name) && !str_contains($vietnameseHtml, $englishName),
        'Vietnamese category route renders the Vietnamese category and its children');
    $_SERVER['HTTP_ACCEPT_LANGUAGE'] = 'en';
    $_COOKIE['language'] = 'en';
    [$status, $legacyHtml] = page($router, $categoryPath . '?language=en', ['language' => 'en']);
    unset($_SERVER['HTTP_ACCEPT_LANGUAGE']);
    unset($_COOKIE['language']);
    check($status === 200 && str_contains($legacyHtml, $child->name), 'Unprefixed routes default to Vietnamese');
    check(page($router, '/en/' . $child->slug)[0] === 404, 'Missing category translation returns 404');
    [$status, $homeHtml] = page($router, '/en/');
    check($status === 200 && str_contains($homeHtml, '<html lang="en-US">')
        && str_contains($homeHtml, $englishName), 'English prefix filters home categories and navigation');
    [$status, $catalogHtml] = page($router, '/vi/san-pham?search=abc', ['search' => 'abc']);
    check($status === 200 && str_contains($catalogHtml, APP_URL . '/en/san-pham?search=abc'),
        'Language switch preserves search when changing the URL prefix');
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
        'is_hot' => '1',
        'is_new' => '1',
    ];
    $productAdmin->saveForm($productForm, []);
    $product = $catalog->findBySlug($productForm['slug']);
    check($product !== null && $product->categoryId === $leaf->id, 'Product category assignment');
    check($product->badges === ['hot', 'new'],
        'Product badges are mapped from the stored flags');
    check((new Product(badges: ['new', 'limited', 'new', true, ['hot'], ' ']))->badges === ['new', 'limited'],
        'Product accepts new badge codes and filters blank, non-string and duplicate values');
    $newsFallback = new class($pdo) extends NewsRepository {
        public function findBySlug(string $slug, ?string $language = null): ?News
        {
            throw new LogicException('A product rendering error must not enter the legacy news fallback.');
        }
    };
    $slugController = new SlugController(
        $container->make(CategoryServiceInterface::class),
        $container->make(ProductController::class),
        $container->make(RegressionProductDetailController::class),
        $container->make(ProductServiceInterface::class),
        $newsFallback
    );
    try {
        $slugController->resolve($product->slug);
        throw new RuntimeException('Expected a product rendering error.');
    } catch (NotFoundException $exception) {
        check(str_contains($exception->detail(), 'Render product'), 'Slug resolution preserves rendering errors');
    }
    check(($catalog->searchCatalog('KEM ĐỎ ' . $token)[0]->id ?? null) === $product->id, 'Case-insensitive catalog search');
    check($catalog->searchCatalog('Kem Do ' . $token) === [], 'Accent-sensitive catalog search');
    check(($catalog->searchCatalog($token . ' 20%')[0]->id ?? null) === $product->id, 'Percent is literal in SQL search');
    $global = $container->make(GlobalSearchServiceInterface::class)->search(strtoupper($token));
    check(count($global['products']) === 1 && count($global['categories']) === 4, 'Global search with native PDO prepares');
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
    $submissions = $container->make(LeadSubmissionService::class);
    $submissions->submitNewsletter(['fullname' => 'Newsletter fixture', 'phone' => '0900000000']);
    $submissions->submitConsultation(['fullname' => 'Consultation fixture', 'phone' => '0900000000', 'product_id' => $product->id]);
    $newsletter = $adminLeads->findAll('Newsletter fixture')[0] ?? [];
    $consultation = $adminLeads->findAll('Consultation fixture')[0] ?? [];
    check($newsletter['type'] === 'newsletter' && $newsletter['email'] === '' && $newsletter['description'] === '',
        'Newsletter optional fields satisfy database constraints');
    check($consultation['type'] === 'product_consultation' && (int) $consultation['product_id'] === $product->id,
        'Consultation stores the product and accepts omitted optional fields');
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
    check(str_contains($searchHtml, 'BÁN CHẠY') && str_contains($searchHtml, 'MỚI'), 'Product card renders translated badges');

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

    $englishLeafSlug = 'sensitive-skin-' . $token;
    $englishLeaf = $container->make(AdminCategoryRepositoryInterface::class)->create([
        'name' => 'Sensitive Skin', 'slug' => $englishLeafSlug, 'description' => '', 'language_code' => 'en',
        'parent_id' => $englishId,
    ]);
    $englishProductSlug = 'face-cream-' . $token;
    $englishProduct = $container->make(AdminProductRepositoryInterface::class)->create([
        'name' => 'Face Cream', 'slug' => $englishProductSlug, 'description' => '', 'short_description' => '',
        'language_code' => 'en', 'category_id' => $englishLeaf,
    ]);
    $englishCatalogTrail = [
        ['Home', APP_URL . '/en/'],
        ['Products', APP_URL . '/en/san-pham'],
        [$englishName, APP_URL . '/en' . $categoryPath],
        ['Sensitive Skin', APP_URL . '/en/' . $englishLeafSlug],
    ];
    $trail = BreadcrumbTrail::make()
        ->add('  ', APP_URL)
        ->addCategories([$categories->findById($englishId), $categories->findById($englishLeaf)], $englishLeaf);
    check(array_column($trail->items(), 'label') === [$englishName], 'Fluent trail skips blank labels and the excluded category');
    checkBreadcrumbs($router, '/en/' . $englishLeafSlug, $englishCatalogTrail);
    $schema->saveForTarget(SeoSchemaType::Product, (string) $englishProduct,
        '[{"@type":"Product","name":"Custom schema"},{"@type":"BreadcrumbList","itemListElement":[]}]');
    checkBreadcrumbs($router, '/en/' . $englishProductSlug, [
        ...$englishCatalogTrail,
        ['Face Cream', APP_URL . '/en/' . $englishProductSlug],
    ]);
    check(page($router, '/vi/' . $englishProductSlug)[0] === 404, 'Translated slug only resolves in its own locale');

    $englishNewsCategorySlug = 'skin-research-' . $token;
    $englishNewsCategory = $newsCategories->create([
        'name' => 'Skin Research', 'slug' => $englishNewsCategorySlug, 'description' => '', 'language_code' => 'en',
    ]);
    $englishNewsChildSlug = 'research-notes-' . $token;
    $englishNewsChild = $newsCategories->create([
        'name' => 'Research Notes', 'slug' => $englishNewsChildSlug, 'description' => '', 'language_code' => 'en',
        'parent_id' => $englishNewsCategory,
    ]);
    $englishNewsSlug = 'skin-research-update-' . $token;
    $container->make(AdminNewsRepositoryInterface::class)->create([
        'title' => 'Skin Research Update', 'slug' => $englishNewsSlug, 'description' => '', 'content' => '',
        'language_code' => 'en', 'category_id' => $englishNewsChild,
    ]);
    $englishNewsTrail = [
        ['Home', APP_URL . '/en/'],
        ['Skin Research', APP_URL . '/en/tin-tuc/danh-muc/' . $englishNewsCategorySlug],
        ['Research Notes', APP_URL . '/en/tin-tuc/danh-muc/' . $englishNewsChildSlug],
    ];
    checkBreadcrumbs($router, '/en/tin-tuc/danh-muc/' . $englishNewsChildSlug, $englishNewsTrail);
    checkBreadcrumbs($router, '/en/tin-tuc/' . $englishNewsSlug, [
        ...$englishNewsTrail,
        ['Skin Research Update', APP_URL . '/en/tin-tuc/' . $englishNewsSlug],
    ]);
    checkBreadcrumbs($router, '/vi/', []);
    checkBreadcrumbs($router, '/ja/san-pham', [
        ['ホーム', APP_URL . '/ja/'],
        ['商品', APP_URL . '/ja/san-pham'],
    ], 'パンくずリスト');
    checkBreadcrumbs($router, '/vi/gioi-thieu', [
        ['Trang chủ', APP_URL . '/vi/'],
        ['Giới thiệu', APP_URL . '/vi/gioi-thieu'],
    ]);
    $pdo->exec("INSERT INTO site_contents (section_key, language_code, title) VALUES ('about_schema', 'en', 'About our laboratory')");
    checkBreadcrumbs($router, '/en/gioi-thieu', [
        ['Home', APP_URL . '/en/'],
        ['About our laboratory', APP_URL . '/en/gioi-thieu'],
    ]);

    $sourceProductSlug = 'nhom-san-pham-' . $token;
    $translatedProductSlug = 'translated-product-' . $token;
    $productAdmin->saveForm(['name' => 'Sản phẩm gốc', 'slug' => $sourceProductSlug, 'price' => '120000', 'sku' => 'GROUP-SKU'], []);
    $sourceProduct = $catalog->findBySlug($sourceProductSlug, 'vi');
    check($sourceProduct?->groupId !== null, 'An independent product creates its own group');
    [$status, $translationForm] = page($router, '/admin/products/create', ['translation_of' => $sourceProduct->id]);
    check($status === 200 && str_contains($translationForm, 'name="translation_of"')
        && str_contains($translationForm, 'value="GROUP-SKU"'), 'Admin translation form inherits shared product data');
    $productAdmin->saveForm([
        'name' => 'Translated product', 'slug' => $translatedProductSlug, 'language_code' => 'en',
        'translation_of' => $sourceProduct->id, 'price' => '5', 'sku' => 'IGNORED', 'is_hot' => '1',
    ], []);
    $productService = $container->make(ProductServiceInterface::class);
    $translation = $productService->findProductByGroup($sourceProduct->groupId, 'en');
    check($translation?->slug === $translatedProductSlug && $translation->group->sku === 'GROUP-SKU'
        && $translation->group->price === 120000.0 && $translation->badges === ['hot'],
        'Translated product inherits SKU and price and keeps locale-specific slug and badges');
    [$status, $groupList] = page($router, '/admin/products', ['q' => 'Translated product']);
    check($status === 200 && substr_count($groupList, 'data-product-group=') === 1
        && str_contains($groupList, 'data-product-group="' . $sourceProduct->groupId . '"')
        && str_contains($groupList, 'data-product-row="' . $sourceProduct->id . '"')
        && str_contains($groupList, 'data-product-row="' . $translation->id . '"')
        && substr_count($groupList, 'SKU GROUP-SKU') === 1,
        'Admin lists one group with all translations when the search matches one variant');
    check($productService->findProductByGroup($sourceProduct->groupId, 'ja') === null, 'A missing group language does not fall back');
    $productAdmin->batchUpdate([['id' => $translation->id, 'price' => 135000]]);
    check($catalog->findById($sourceProduct->id)?->group->price === 135000.0, 'Batch price update reaches all translations');
    $productWriter = $container->make(AdminProductRepositoryInterface::class);
    try {
        $productWriter->update($translation->id, ['price' => 1, 'language_code' => 'vi']);
        throw new RuntimeException('Expected an atomic product update to fail on the duplicate language');
    } catch (PDOException $exception) {
        check((int) ($exception->errorInfo[1] ?? 0) === 1062
            && $catalog->findById($sourceProduct->id)?->group->price === 135000.0,
            'A failed variant update does not change group pricing');
    }
    try {
        $productWriter->create([
            'group_id' => $sourceProduct->groupId, 'language_code' => 'en', 'name' => 'Duplicate variant',
            'slug' => 'duplicate-' . $token, 'short_description' => '', 'description' => '',
        ]);
        throw new RuntimeException('Expected the group-language constraint to reject a duplicate');
    } catch (ValidationException $exception) {
        check(isset($exception->errors()['language_code']), 'Unique group-language constraint rejects duplicate translations');
    }
    [$status, $groupHtml] = page($router, '/vi/' . $sourceProductSlug);
    check($status === 200
        && str_contains($groupHtml, 'hreflang="en" href="' . APP_URL . '/en/' . $translatedProductSlug . '"')
        && str_contains($groupHtml, 'href="' . APP_URL . '/ja/"')
        && !str_contains($groupHtml, APP_URL . '/en/' . $sourceProductSlug)
        && str_contains($groupHtml, '"sku":"GROUP-SKU"') && str_contains($groupHtml, '"price":"135000"'),
        'Product switcher and SEO use the translated slug and shared facts');
    $reviewAdmin->saveForm([
        'author' => 'Khách VN', 'content' => 'Nhận xét riêng tiếng Việt', 'rating' => 5, 'product_id' => $sourceProduct->id,
    ], []);
    $reviewAdmin->saveForm([
        'author' => 'English customer', 'content' => 'English-only review', 'rating' => 2, 'product_id' => $translation->id,
    ], []);
    foreach ([
        ['/vi/' . $sourceProductSlug, 'Nhận xét riêng tiếng Việt', 'English-only review'],
        ['/en/' . $translatedProductSlug, 'English-only review', 'Nhận xét riêng tiếng Việt'],
    ] as [$reviewPath, $localReview, $otherReview]) {
        [$status, $reviewHtml] = page($router, $reviewPath);
        check($status === 200 && str_contains($reviewHtml, '3,50/5')
            && str_contains($reviewHtml, '"ratingValue":3.5,"reviewCount":2')
            && str_contains($reviewHtml, '"reviewBody":"' . $localReview . '"')
            && !str_contains($reviewHtml, $otherReview),
            'Product translations share the rating but publish only their local reviews');
    }

    $categoryAdmin->saveForm([
        'name' => 'Research JP', 'slug' => 'research-jp-' . $token,
        'language_code' => 'ja', 'translation_of' => $englishNewsCategory,
    ], [], newsCategory: true);
    $translatedCategory = $newsCategories->findBySlug('research-jp-' . $token, 'ja');
    check($translatedCategory?->groupId === $newsCategories->findById($englishNewsCategory)?->groupId,
        'News categories have explicit translation groups');
    $sourceNews = $news->findBySlug($englishNewsSlug, 'en');
    $newsAdmin->saveForm([
        'title' => 'News in Japanese', 'slug' => 'article-jp-' . $token, 'content' => 'Translated body',
        'language_code' => 'ja', 'translation_of' => $sourceNews->id, 'category_id' => $translatedCategory->id,
    ], []);
    [$status, $articleGroupHtml] = page($router, '/en/tin-tuc/' . $englishNewsSlug);
    check($status === 200 && str_contains($articleGroupHtml, 'hreflang="ja" href="' . APP_URL . '/ja/tin-tuc/article-jp-' . $token . '"'),
        'Article translation links use the matching group and localized slug');
} finally {
    $pdo->rollBack();
    session_destroy();
}

echo "OK: categories, search, news URLs, legacy dates, reviews, breadcrumbs, i18n and SEO lifecycle.\n";
