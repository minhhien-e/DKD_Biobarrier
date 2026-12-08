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
            'pageTitle' => 'Giới thiệu - ' . APP_NAME,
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
