<?php

class AdminDashboardController extends AdminBaseController
{
    private DashboardStatsProvider $statsProvider;

    public function __construct(
        DashboardStatsProvider $statsProvider
    ) {
        parent::__construct();
        $this->statsProvider = $statsProvider;
    }

    public function index(): void
    {
        $labels = [
            'categories' => 'Danh mục',
            'products' => 'Sản phẩm',
            'news' => 'Tin tức / Blog',
            'reviews' => 'Đánh giá',
            'site_contents' => 'Nội dung tĩnh',
            'leads' => 'Khách liên hệ',
        ];

        $counts = $this->statsProvider->getCounts();
        $stats = [];
        foreach ($labels as $key => $label) {
            $stats[$key] = ['label' => $label, 'count' => $counts[$key]];
        }

        $this->renderAdmin('admin/dashboard.php', [
            'pageTitle' => 'Dashboard - Quản trị ' . APP_NAME,
            'activeMenu' => 'dashboard',
            'stats' => $stats,
        ]);
    }
}
