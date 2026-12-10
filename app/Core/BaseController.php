<?php

class BaseController extends ViewController
{
    private LayoutServiceInterface $layoutService;
    private ?SeoMetaServiceInterface $seoMetaService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ?SeoMetaServiceInterface $seoMetaService = null,
        private ?SeoSchemaService $seoSchemaService = null
    ) {
        $this->layoutService = $layoutService;
        $this->seoMetaService = $seoMetaService;
    }

    public function render(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/user/main.php',
        ?BaseEntity $schemaEntity = null,
        SeoSchemaType $schemaType = SeoSchemaType::Page
    ): void {
        $seo = [];
        $path = normalize_request_path();
        $key = trim($path, '/') ?: HOME_PAGE_KEY;
        $targetKey = $schemaType === SeoSchemaType::Page ? $key : (string) $schemaEntity?->id;

        if ($this->seoMetaService !== null) {
            $meta = $this->seoMetaService->findForTarget($schemaType, $targetKey, $key);
            if ($meta?->isActive) {
                $seo = array_filter([
                    'pageTitle' => $meta->title,
                    'metaDescription' => $meta->description,
                    'canonicalUrl' => seo_absolute_url($meta->canonicalUrl, allowFragment: false) ?? '',
                    'metaRobots' => $meta->robots,
                    'ogTitle' => $meta->ogTitle,
                    'ogDescription' => $meta->ogDescription,
                    'ogImage' => $meta->ogImage,
                ], static fn(string $value): bool => $value !== '');
            }
        }

        $seo['jsonLdForHead'] = $this->seoSchemaService?->forTarget($schemaType, $targetKey, $schemaEntity);

        $this->renderView($view, array_merge(
            $this->layoutService->getLayoutData(),
            ['canonicalUrl' => APP_URL . $path],
            $data,
            $seo
        ), $layout);
    }

    public function renderNotFound(string $message = 'Trang bạn đang tìm kiếm không tồn tại hoặc đã bị di chuyển.'): void
    {
        http_response_code(404);
        $this->renderView('errors/404.php', array_merge($this->layoutService->getLayoutData(), [
            'pageTitle' => '404 - Không tìm thấy trang - ' . APP_NAME,
            'errorMessage' => $message,
        ]), 'layouts/user/main.php');
    }
}
