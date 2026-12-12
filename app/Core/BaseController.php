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
        $path = normalize_request_path();
        $key = trim($path, '/') ?: HOME_PAGE_KEY;
        $targetKey = $schemaType === SeoSchemaType::Page ? $key : (string) $schemaEntity?->id;

        $legacyPath = match (true) {
            $schemaEntity instanceof NewsCategory => null,
            $schemaEntity instanceof News => $schemaEntity->slug,
            default => $key,
        };
        $meta = $this->seoMetaService?->findForTarget($schemaType, $targetKey, $legacyPath, $schemaEntity);
        $defaults = array_replace(SeoHead::defaults($key, $schemaEntity), ['canonicalUrl' => APP_URL . $path], $data);
        $seo = SeoHead::effective($defaults, $meta, $schemaEntity);
        $seo['jsonLdForHead'] = $this->seoSchemaService?->forTarget($schemaType, $targetKey, $schemaEntity);

        $this->renderView($view, array_merge($this->layoutService->getLayoutData(), $seo), $layout);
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
