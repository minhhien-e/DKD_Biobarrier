<?php

class AboutController extends BaseController
{
    private ContentServiceInterface $contentService;

    public function __construct(
        LayoutServiceInterface $layoutService,
        ContentServiceInterface $contentService
    ) {
        parent::__construct($layoutService);
        $this->contentService = $contentService;
    }

    public function index(): void
    {
        $this->render('about.php', [
            'structuredData' => [
                '@context' => 'https://schema.org', '@type' => 'AboutPage',
                'name' => 'Giới thiệu ' . APP_NAME, 'url' => APP_URL . '/gioi-thieu',
                'isPartOf' => ['@type' => 'WebSite', 'name' => APP_NAME, 'url' => APP_URL],
            ],
            'pageTitle' => 'Giới thiệu - ' . APP_NAME,
            'metaDescription' => 'Tìm hiểu về ' . APP_NAME . ', hành trình phát triển và các giải pháp chăm sóc da.',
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
