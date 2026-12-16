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
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->orderService->searchOrdersPaginated(
            $search,
            $statusFilter,
            $dateFrom !== '' ? $dateFrom : null,
            $dateTo !== '' ? $dateTo : null,
            $page,
            15
        );

        $filterParams = array_filter([
            'q' => $search,
            'status' => $status,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'page' => $result['page'] > 1 ? (string) $result['page'] : '',
        ], static fn(string $v): bool => $v !== '');
        $filterQuery = $filterParams !== [] ? ('?' . http_build_query($filterParams)) : '';

        $this->renderAdmin('admin/orders/index.php', [
            'pageTitle' => 'Quản lý đơn hàng - ' . APP_NAME,
            'pageHeading' => 'Quản lý đơn hàng',
            'activeMenu' => 'orders',
            'orders' => $result['items'],
            'pagination' => $result,
            'searchTerm' => $search,
            'selectedStatus' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'filterQuery' => $filterQuery,
        ]);
    }

    public function show(string $id): void
    {
        $lang = $this->resolveAdminLang($_GET['lang'] ?? null);
        $returnQuery = trim((string) ($_GET['return'] ?? ''));
        if ($returnQuery !== '' && !str_starts_with($returnQuery, '?')) {
            $returnQuery = '';
        }

        try {
            $order = $this->orderService->getOrder((int) $id);
        } catch (NotFoundException) {
            $this->flash('error', 'Không tìm thấy đơn hàng.');
            $this->redirect('/admin/orders' . $returnQuery);
        }

        $this->renderAdmin('admin/orders/show.php', [
            'pageTitle' => 'Đơn hàng #' . $order->orderCode . ' - ' . APP_NAME,
            'pageHeading' => 'Chi tiết đơn hàng #' . $order->orderCode,
            'activeMenu' => 'orders',
            'order' => $order,
            'payment' => $this->orderService->payment((int)$id),
            'selectedLang' => $lang,
            'languages' => $this->languages->all(),
            'returnQuery' => $returnQuery,
        ]);
    }

    public function payment(string $id): void
    {
        $this->verifyCsrf();
        try {
            $this->orderService->changePayment((int)$id, (string)($_POST['status'] ?? ''), trim($_POST['reference'] ?? ''));
        } catch (AppException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/admin/orders/'.(int)$id);
    }

    public function updateStatus(string $id): void
    {
        $this->verifyCsrf();
        $status = trim((string) ($_POST['status'] ?? ''));
        $note = trim((string) ($_POST['note'] ?? ''));
        $returnTo = trim((string) ($_POST['return_to'] ?? ''));
        $redirectTarget = ($returnTo !== '' && str_starts_with($returnTo, '/admin/orders'))
            ? $returnTo
            : ('/admin/orders/' . (int) $id);

        try {
            $this->orderService->transitionStatus((int) $id, $status, $note, 'admin');
            $this->flash('success', 'Đã cập nhật trạng thái đơn hàng thành công.');
        } catch (AppException|InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage());
        }

        $this->redirect($redirectTarget);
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
