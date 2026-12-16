<?php

class OrderController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        private OrderServiceInterface $orderService,
        private CustomerSession $customerSession,
        ?SeoSchemaService $seoSchemaService = null,
        ?BreadcrumbService $breadcrumbService = null
    ) {
        parent::__construct($layoutService, $seoMetaService, $seoSchemaService, $breadcrumbService);
    }

    public function index(): void
    {
        header('Location: ' . public_url('/tra-cuu-don-hang', RequestLanguage::current()), true, 302);
        exit;
    }

    public function lookup(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $language = RequestLanguage::current();
        $code = strtoupper(trim((string) ($_GET['code'] ?? '')));
        $order = null;
        $notFound = false;

        if ($code !== '') {
            try {
                $order = $this->orderService->getOrderByCode($code);
            } catch (NotFoundException) {
                $notFound = true;
            }
        }

        $flash = $_SESSION['_user_order_flash'] ?? null;
        unset($_SESSION['_user_order_flash']);

        $this->render('order_lookup.php', [
            'pageTitle' => 'Tra cứu đơn hàng - ' . APP_NAME,
            'code' => $code,
            'order' => $order,
            'notFound' => $notFound,
            'lang' => $language,
            'isLoggedIn' => $this->customerSession->currentCustomer() !== null,
            'orderFlash' => is_array($flash) ? $flash : null,
        ], pageKey: 'tra-cuu-don-hang');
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

        $target = public_url('/tai-khoan', $language) . ($backQuery !== '' && str_starts_with($backQuery, '?') ? $backQuery : '');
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

        $target = public_url('/tai-khoan', $language) . ($backQuery !== '' && str_starts_with($backQuery, '?') ? $backQuery : '');
        header('Location: ' . $target);
        exit;
    }

    public function confirmReceived(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $language = RequestLanguage::current();
        $orderCode = trim((string) ($_POST['order_code'] ?? ''));

        try {
            $customer = $this->customerSession->currentCustomer();
            if ($customer === null) {
                throw new ValidationException('Vui lòng đăng nhập để xác nhận nhận hàng.');
            }
            if (!$this->customerSession->acceptsCsrf($_POST['_csrf'] ?? null)) {
                throw new ValidationException('Phiên làm việc đã hết hạn, vui lòng tải lại trang.');
            }

            $order = $this->orderService->getOrderByCode($orderCode);
            $ownsOrder = ($order->customerId !== null && $order->customerId === $customer->id)
                || ($order->customerEmail !== '' && strcasecmp($order->customerEmail, $customer->email) === 0);
            if (!$ownsOrder) {
                throw new ValidationException('Bạn không có quyền xác nhận đơn hàng này.');
            }

            $updated = $this->orderService->confirmCustomerReceived((int) $order->id);
            if ($updated->status === OrderStatus::Completed) {
                $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã xác nhận nhận hàng! Đơn hàng #' . $order->orderCode . ' đã hoàn thành.'];
            } else {
                $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã xác nhận nhận hàng cho đơn #' . $order->orderCode . '. Đơn sẽ hoàn thành khi shop xác nhận đã giao.'];
            }
        } catch (AppException|InvalidArgumentException $e) {
            $_SESSION['_user_order_flash'] = ['type' => 'error', 'message' => $e->getMessage()];
        }

        header('Location: ' . public_url('/tai-khoan', $language) . '?tab=orders');
        exit;
    }

    private function phoneMatches(string $storedPhone, string $inputPhone): bool
    {
        $a = preg_replace('/[^\d]/', '', $storedPhone) ?? '';
        $b = preg_replace('/[^\d]/', '', $inputPhone) ?? '';
        return $b !== '' && strlen($b) >= 6 && str_ends_with($a, $b);
    }
}
