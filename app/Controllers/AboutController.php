<?php

class AboutController extends BaseController
{
    private ContentServiceInterface $contentService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        ContentServiceInterface $contentService,
        ?SeoSchemaService $seoSchemaService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService);
        $this->contentService = $contentService;
    }

    public function index(): void
    {
        $this->render('about.php', [
            'pageTitle' => 'Giới thiệu - ' . APP_NAME,
            'metaDescription' => 'Tìm hiểu về ' . APP_NAME . ', hành trình phát triển và các giải pháp chăm sóc da.',
            'breadcrumbs' => [
                ['name' => 'Trang chủ', 'url' => APP_URL . '/'],
                ['name' => 'Giới thiệu'],
            ],
            'banner' => $this->contentService->getSection('hero_banner'),
            'about' => $this->contentService->getSection('about_us'),
            'journey' => $this->contentService->getSection('company_journey'),
            'visionMission' => $this->contentService->getSection('vision_mission'),
            'coreValues' => $this->contentService->getSection('core_values'),
            'formulas' => $this->contentService->getSection('superior_formulas'),
            'skinCare' => $this->contentService->getSection('skin_care_values'),
            'patents' => $this->contentService->getSection('patents'),
        ]);
    }
}
