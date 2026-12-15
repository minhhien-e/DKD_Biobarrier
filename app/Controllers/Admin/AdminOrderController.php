<?php

class AdminOrderController extends AdminBaseController
{
    public function __construct(
        private OrderServiceInterface $orderService,
        private LanguageService $languages
    ) {
        parent::__construct();
    }

    public function index(): void
    {
        $search = $this->searchTerm();
        $status = trim((string) ($_GET['status'] ?? ''));
        $statusFilter = $status !== '' ? $status : null;
        $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
        $dateTo = trim((string) ($_GET['date_to'] ?? ''));
        $lang = RequestLanguage::DEFAULT;

        $this->renderAdmin('admin/orders/index.php', [
            'pageTitle' => 'Quản lý đơn hàng - ' . APP_NAME,
            'pageHeading' => 'Quản lý đơn hàng',
            'activeMenu' => 'orders',
            'orders' => $this->orderService->searchOrders(
                $search,
                $lang,
                $statusFilter,
                $dateFrom !== '' ? $dateFrom : null,
                $dateTo !== '' ? $dateTo : null
            ),
            'searchTerm' => $search,
            'selectedStatus' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'selectedLang' => $lang,
        ]);
    }

    public function show(string $id): void
    {
        $lang = $this->resolveAdminLang($_GET['lang'] ?? null);
        try {
            $order = $this->orderService->getOrder((int) $id, $lang);
        } catch (NotFoundException) {
            $this->flash('error', 'Không tìm thấy đơn hàng.');
            $this->redirect('/admin/orders');
        }

        $this->renderAdmin('admin/orders/show.php', [
            'pageTitle' => 'Đơn hàng #' . $order->orderCode . ' - ' . APP_NAME,
            'pageHeading' => 'Chi tiết đơn hàng #' . $order->orderCode,
            'activeMenu' => 'orders',
            'order' => $order,
            'selectedLang' => $lang,
            'languages' => $this->languages->all(),
        ]);
    }

    public function updateStatus(string $id): void
    {
        $this->verifyCsrf();
        $status = trim((string) ($_POST['status'] ?? 'pending'));
        $this->orderService->updateStatus((int) $id, $status);
        $this->flash('success', 'Đã cập nhật trạng thái đơn hàng.');

        $returnTo = trim((string) ($_POST['return_to'] ?? ''));
        if ($returnTo !== '' && str_starts_with($returnTo, '/admin/orders')) {
            $this->redirect($returnTo);
        }

        $this->redirect('/admin/orders');
    }

    private function resolveAdminLang(mixed $raw): string
    {
        if (is_string($raw) && trim($raw) !== '') {
            $found = $this->languages->find(strtolower(trim($raw)));
            if ($found !== null) {
                return $found->code;
            }
        }

        return RequestLanguage::DEFAULT;
    }
}
