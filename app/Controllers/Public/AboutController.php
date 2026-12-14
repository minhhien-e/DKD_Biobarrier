<?php

class AboutController extends BaseController
{
    private ContentServiceInterface $contentService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ContentServiceInterface $contentService,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
        $this->contentService = $contentService;
    }

    public function index(): void
    {
        $language = RequestLanguage::current();
        $this->render('about.php', [
            'banner' => $this->contentService->getLocalizedSection('hero_banner', $language),
            'about' => $this->contentService->getLocalizedSection('about_us', $language),
            'journey' => $this->contentService->getLocalizedSection('company_journey', $language),
            'visionMission' => $this->contentService->getLocalizedSection('vision_mission', $language),
            'coreValues' => $this->contentService->getLocalizedSection('core_values', $language),
            'formulas' => $this->contentService->getLocalizedSection('superior_formulas', $language),
            'skinCare' => $this->contentService->getLocalizedSection('skin_care_values', $language),
            'patents' => $this->contentService->getLocalizedSection('patents', $language),
        ], pageKey: 'gioi-thieu');
    }
}
