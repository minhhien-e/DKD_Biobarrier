<?php

class BaseController extends ViewController
{
    private LayoutServiceInterface $layoutService;
    private ?SeoMetaServiceInterface $seoMetaService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ?SeoMetaServiceInterface $seoMetaService = null,
        private ?SeoSchemaService $seoSchemaService = null,
        private ?BreadcrumbService $breadcrumbService = null
    ) {
        $this->layoutService = $layoutService;
        $this->seoMetaService = $seoMetaService;
    }

    public function render(
        string $view,
        array $data = [],
        ?string $layout = 'layouts/user/main.php',
        ?BaseEntity $schemaEntity = null,
        SeoSchemaType $schemaType = SeoSchemaType::Page,
        ?string $pageKey = null
    ): void {
        $path = RequestLanguage::routePath(normalize_request_path());
        $language = RequestLanguage::current();
        $key = $pageKey ?? (trim($path, '/') ?: HOME_PAGE_KEY);
        $targetKey = $schemaType === SeoSchemaType::Page
            ? ContentSchema::pageTargetKey($key, $language)
            : (string) $schemaEntity?->id;

        $legacyPath = match (true) {
            $schemaEntity instanceof NewsCategory => null,
            $schemaEntity !== null && $language !== RequestLanguage::DEFAULT => null,
            $schemaEntity instanceof News => $schemaEntity->slug,
            default => $language === RequestLanguage::DEFAULT ? $key : null,
        };
        $meta = $this->seoMetaService?->findForTarget($schemaType, $targetKey, $legacyPath, $schemaEntity);
        $canonical = $schemaEntity instanceof Product || $schemaEntity instanceof Category
            || $schemaEntity instanceof News || $schemaEntity instanceof NewsCategory
            ? entity_url($schemaEntity)
            : public_url($path);
        $defaults = array_replace(SeoMetaResolver::buildDefaults($key, $schemaEntity), ['canonicalUrl' => $canonical], $data);
        $seo = SeoMetaResolver::resolve($defaults, $meta, $schemaEntity);
        $breadcrumbKey = $schemaType === SeoSchemaType::Page ? $key : $targetKey;
        $breadcrumbs = $this->breadcrumbService?->build($schemaType, $breadcrumbKey, $schemaEntity, $language) ?? [];
        $seo['breadcrumbs'] = $breadcrumbs;
        $seo['breadcrumbNavigationLabel'] = $this->breadcrumbService?->navigationLabel($language);
        $seo['jsonLdForHead'] = $this->seoSchemaService?->forTarget($schemaType, $targetKey, $schemaEntity, $breadcrumbs);

        $this->renderView($view, array_merge($this->layoutService->getLayoutData($language, $schemaEntity), $seo), $layout);
    }

    public function renderNotFound(?string $message = null): void
    {
        http_response_code(404);
        $this->renderView('errors/404.php', array_merge($this->layoutService->getLayoutData(RequestLanguage::current()), [
            'pageTitle' => Translator::translate('common.error.title', ['name' => APP_NAME]),
            'errorMessage' => $message ?? Translator::translate('common.error.not_found_message'),
        ]), 'layouts/user/main.php');
    }
}
