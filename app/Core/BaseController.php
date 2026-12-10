<?php

class BaseController extends ViewController
{
    private LayoutServiceInterface $layoutService;
    private ?SeoMetaServiceInterface $seoMetaService;

    public function __construct(LayoutServiceInterface $layoutService, ?SeoMetaServiceInterface $seoMetaService = null)
    {
        $this->layoutService = $layoutService;
        $this->seoMetaService = $seoMetaService;
    }

    public function render(string $view, array $data = [], ?string $layout = 'layouts/user/main.php'): void
    {
        $seo = [];
        if ($this->seoMetaService !== null) {
            $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
            $key = trim($path, '/') ?: 'home';
            $meta = $this->seoMetaService->findByPageKey($key);
            if ($meta !== null) {
                $seo = array_filter([
                    'pageTitle' => $meta->title,
                    'metaDescription' => $meta->description,
                    'metaKeywords' => $meta->keywords,
                    'canonicalUrl' => $meta->canonicalUrl,
                    'ogImage' => $meta->ogImage,
                ], static fn(string $value): bool => $value !== '');
            }
        }
        $this->renderView($view, array_merge($this->layoutService->getLayoutData(), $data, $seo), $layout);
    }

    public function renderNotFound(string $message = 'Trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.'): void
    {
        http_response_code(404);
        $this->render('errors/404.php', [
            'pageTitle' => '404 - Không tìm thấy trang - ' . APP_NAME,
            'errorMessage' => $message,
        ]);
    }
}
