<?php

class OrderController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        private OrderServiceInterface $orderService,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
    }

    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $language = RequestLanguage::current();
        $q = trim((string) ($_GET['q'] ?? ($_GET['code'] ?? '')));
        $status = trim((string) ($_GET['status'] ?? ''));
        $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
        $dateTo = trim((string) ($_GET['date_to'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $pagination = $this->orderService->searchOrdersPaginated(
            $q,
            $status !== '' ? $status : null,
            $dateFrom !== '' ? $dateFrom : null,
            $dateTo !== '' ? $dateTo : null,
            $page,
            10
        );

        $flash = $_SESSION['_user_order_flash'] ?? null;
        unset($_SESSION['_user_order_flash']);

        $this->render('orders.php', [
            'orders' => $pagination['items'],
            'pagination' => $pagination,
            'searchTerm' => $q,
            'selectedStatus' => $status,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'currentLanguage' => $language,
            'orderFlash' => is_array($flash) ? $flash : null,
        ], pageKey: 'don-hang');
    }

    public function cancel(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $language = RequestLanguage::current();
        $orderCode = trim((string) ($_POST['order_code'] ?? ''));
        $phone = trim((string) ($_POST['customer_phone'] ?? ''));
        $reason = trim((string) ($_POST['reason'] ?? ''));
        $backQuery = trim((string) ($_POST['back_query'] ?? ''));

        try {
            $order = $this->orderService->getOrderByCode($orderCode);
            if ($phone === '' || !$this->phoneMatches($order->customerPhone, $phone)) {
                throw new ValidationException('Vui lòng nhập đúng số điện thoại đặt hàng để hủy đơn.');
            }
            if ($order->status !== OrderStatus::Pending) {
                throw new ValidationException('Chỉ có thể hủy đơn hàng đang ở trạng thái Chờ xác nhận.');
            }

            $note = $reason !== '' ? ('Khách hủy: ' . $reason) : 'Khách hàng tự hủy đơn.';
            $this->orderService->transitionStatus((int) $order->id, OrderStatus::Cancelled->value, $note, 'customer');
            $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã hủy đơn hàng #' . $order->orderCode . ' thành công.'];
        } catch (AppException|InvalidArgumentException $e) {
            $_SESSION['_user_order_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }

        $target = public_url('/don-hang', $language) . ($backQuery !== '' && str_starts_with($backQuery, '?') ? $backQuery : '');
        header('Location: ' . $target);
        exit;
    }

    public function updateAddress(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $language = RequestLanguage::current();
        $orderCode = trim((string) ($_POST['order_code'] ?? ''));
        $phone = trim((string) ($_POST['customer_phone'] ?? ''));
        $adminAddress = trim((string) ($_POST['shipping_admin_address'] ?? ''));
        $detailAddress = trim((string) ($_POST['shipping_address'] ?? ''));
        $backQuery = trim((string) ($_POST['back_query'] ?? ''));

        try {
            $order = $this->orderService->getOrderByCode($orderCode);
            if ($phone === '' || !$this->phoneMatches($order->customerPhone, $phone)) {
                throw new ValidationException('Vui lòng nhập đúng số điện thoại đặt hàng để đổi địa chỉ.');
            }
            if (!$order->canEditAddress()) {
                throw new ValidationException('Không thể đổi địa chỉ khi đơn hàng đang giao, đã hoàn thành hoặc đã hủy.');
            }

            $this->orderService->updateShippingAddress((int) $order->id, $adminAddress, $detailAddress, 'customer');
            $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã cập nhật địa chỉ giao hàng cho đơn #' . $order->orderCode . '.'];
        } catch (AppException|InvalidArgumentException $e) {
            $_SESSION['_user_order_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }

        $target = public_url('/don-hang', $language) . ($backQuery !== '' && str_starts_with($backQuery, '?') ? $backQuery : '');
        header('Location: ' . $target);
        exit;
    }

    private function phoneMatches(string $storedPhone, string $inputPhone): bool
    {
        $a = preg_replace('/[^\d]/', '', $storedPhone) ?? '';
        $b = preg_replace('/[^\d]/', '', $inputPhone) ?? '';
        return $b !== '' && strlen($b) >= 6 && str_ends_with($a, $b);
    }
}
