<?php

final class AuthController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layout,
        private CustomerAuthenticationWorkflow $auth,
        private CustomerSession $session,
        private OrderServiceInterface $orderService,
        private CustomerRepository $customers
    ) {
        parent::__construct($layout);
    }

    public function account(): void
    {
        header('Cache-Control: no-store');
        $customer = $this->session->currentCustomer();
        if ($customer === null) {
            header('Location: ' . public_url('/dang-nhap') . '?' . http_build_query(['return' => public_url('/tai-khoan')]), true, 303);
            return;
        }

        $search = trim((string) ($_GET['search'] ?? ''));
        $status = trim((string) ($_GET['status'] ?? ''));
        $dateFrom = trim((string) ($_GET['date_from'] ?? ''));
        $dateTo = trim((string) ($_GET['date_to'] ?? ''));
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $result = $this->orderService->searchOrdersPaginated(
            $search,
            $status !== '' ? $status : null,
            $dateFrom !== '' ? $dateFrom : null,
            $dateTo !== '' ? $dateTo : null,
            $page,
            10,
            $customer->id
        );

        $orderFlash = $_SESSION['_user_order_flash'] ?? null;
        unset($_SESSION['_user_order_flash']);

        $this->render('account.php', [
            'pageTitle' => 'Tài khoản của tôi - ' . APP_NAME,
            'customer' => $customer,
            'addresses' => $this->customers->listAddresses($customer->id),
            'csrf' => $this->session->csrf(),
            'orderFlash' => is_array($orderFlash) ? $orderFlash : null,
            'orders' => $result['items'] ?? [],
            'totalOrders' => (int) ($result['total'] ?? 0),
            'page' => (int) ($result['page'] ?? 1),
            'totalPages' => (int) ($result['totalPages'] ?? 1),
            'filters' => [
                'search' => $search,
                'status' => $status,
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
            ],
            'lang' => RequestLanguage::current(),
        ]);
    }

    public function updateProfile(): void
    {
        $customer = $this->requireCustomerForPost();
        if ($customer === null) {
            return;
        }
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        if ($fullName === '' || mb_strlen($fullName, 'UTF-8') > 150) {
            $_SESSION['_user_order_flash'] = ['type' => 'error', 'message' => 'Vui lòng nhập họ tên hợp lệ (tối đa 150 ký tự).'];
        } elseif (mb_strlen($phone, 'UTF-8') > 32) {
            $_SESSION['_user_order_flash'] = ['type' => 'error', 'message' => 'Số điện thoại quá dài.'];
        } else {
            $this->customers->updateProfile($customer->id, $fullName, $phone);
            $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã cập nhật thông tin cá nhân.'];
        }
        header('Location: ' . public_url('/tai-khoan'), true, 303);
    }

    public function saveAddress(): void
    {
        $customer = $this->requireCustomerForPost();
        if ($customer === null) {
            return;
        }
        $addressId = (int) ($_POST['address_id'] ?? 0) ?: null;
        $recipient = trim((string) ($_POST['recipient_name'] ?? ''));
        $phoneCountry = trim((string) ($_POST['phone_country'] ?? '+84')) ?: '+84';
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $adminAddress = trim((string) ($_POST['shipping_admin_address'] ?? ''));
        $detailAddress = trim((string) ($_POST['shipping_address'] ?? ''));
        $isDefault = !empty($_POST['is_default']);

        if ($recipient === '' || $phone === '' || $detailAddress === '') {
            $_SESSION['_user_order_flash'] = ['type' => 'error', 'message' => 'Vui lòng nhập đầy đủ tên người nhận, số điện thoại và địa chỉ chi tiết.'];
        } else {
            $this->customers->saveAddress($customer->id, $addressId, [
                'recipient_name' => mb_substr($recipient, 0, 150, 'UTF-8'),
                'phone_country' => mb_substr($phoneCountry, 0, 10, 'UTF-8'),
                'phone' => mb_substr($phone, 0, 32, 'UTF-8'),
                'admin_address' => mb_substr($adminAddress, 0, 255, 'UTF-8'),
                'detail_address' => mb_substr($detailAddress, 0, 255, 'UTF-8'),
                'is_default' => $isDefault,
            ]);
            $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => $addressId ? 'Đã cập nhật địa chỉ nhận hàng.' : 'Đã thêm địa chỉ nhận hàng mới.'];
        }
        header('Location: ' . public_url('/tai-khoan'), true, 303);
    }

    public function setDefaultAddress(string $id): void
    {
        $customer = $this->requireCustomerForPost();
        if ($customer === null) {
            return;
        }
        $this->customers->setDefaultAddress($customer->id, (int) $id);
        $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã đặt địa chỉ mặc định.'];
        header('Location: ' . public_url('/tai-khoan'), true, 303);
    }

    public function deleteAddress(string $id): void
    {
        $customer = $this->requireCustomerForPost();
        if ($customer === null) {
            return;
        }
        $this->customers->deleteAddress($customer->id, (int) $id);
        $_SESSION['_user_order_flash'] = ['type' => 'success', 'message' => 'Đã xóa địa chỉ nhận hàng.'];
        header('Location: ' . public_url('/tai-khoan'), true, 303);
    }

    private function requireCustomerForPost(): ?Customer
    {
        $this->session->open();
        if (!$this->session->acceptsCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            return null;
        }
        $customer = $this->session->currentCustomer();
        if ($customer === null) {
            header('Location: ' . public_url('/dang-nhap'), true, 303);
            return null;
        }
        return $customer;
    }

    public function logout(): void
    {
        $this->session->open();
        if (!$this->session->acceptsCsrf($_POST['_csrf'] ?? null)) {
            http_response_code(403);
            return;
        }
        $this->session->invalidate();
        header('Location: ' . public_url('/'), true, 303);
    }

    public function register(): void
    {
        if (!$this->acceptSubmission('register')) {
            return;
        }
        [$email, $password, $errors] = $this->credentials();
        $raw = $_POST['full_name'] ?? null;
        $name = is_string($raw) && mb_check_encoding($raw, 'UTF-8') && !str_contains($raw, "\0") ? trim($raw) : '';
        if ($name === '' || mb_strlen($name, 'UTF-8') > 150) {
            $errors['full_name'] = 'Vui lòng nhập họ tên hợp lệ, tối đa 150 ký tự.';
        }
        if (!isset($errors['password']) && mb_strlen($password, 'UTF-8') < 8) {
            $errors['password'] = 'Mật khẩu cần ít nhất 8 ký tự.';
        }
        if (($_POST['password_confirmation'] ?? null) !== $password) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận chưa khớp.';
        }
        if ($errors) {
            $this->show('register', 422, $errors, $email, $name);
            return;
        }
        try {
            $this->auth->register($name, $email, $password, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        } catch (DuplicateCustomerEmail $error) {
            $this->show('register', 422, ['email' => $error->getMessage()], $email, $name);
            return;
        } catch (CustomerRateLimited $error) {
            $this->limited('register', $error, $email, $name);
            return;
        }
        $this->redirectCustomer();
    }

    public function login(): void
    {
        if (!$this->acceptSubmission('login')) {
            return;
        }
        [$email, $password, $errors] = $this->credentials();
        if ($errors) {
            $this->show('login', 422, $errors, $email);
            return;
        }
        try {
            $ok = $this->auth->login($email, $password, $_SERVER['REMOTE_ADDR'] ?? 'unknown');
        } catch (CustomerRateLimited $error) {
            $this->limited('login', $error, $email);
            return;
        }
        if (!$ok) {
            $this->show('login', 422, ['form' => 'Email hoặc mật khẩu không hợp lệ.'], $email);
            return;
        }
        $this->redirectCustomer();
    }

    private function acceptSubmission(string $view): bool
    {
        header('Cache-Control: no-store');
        $customer = $this->session->currentCustomer();
        $post = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
        if ($post && !$this->session->acceptsCsrf($_POST['_csrf'] ?? null)) {
            $this->show($view, 403, ['form' => 'Phiên gửi biểu mẫu không hợp lệ. Vui lòng thử lại.']);
            return false;
        }
        if ($customer !== null) {
            $this->redirectCustomer();
            return false;
        }
        if (!$post) {
            $this->session->rememberDestination($_GET['return'] ?? null);
            $this->show($view, 200);
            return false;
        }
        return true;
    }

    private function credentials(): array
    {
        $errors = [];
        $raw = $_POST['email'] ?? null;
        $email = is_string($raw) && !str_contains($raw, "\0") ? trim($raw) : '';
        if (strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Vui lòng nhập email hợp lệ.';
        }
        $password = $_POST['password'] ?? null;
        if (!is_string($password) || $password === '' || str_contains($password, "\0")
            || !mb_check_encoding($password, 'UTF-8') || strlen($password) > 72) {
            $errors['password'] = 'Vui lòng nhập mật khẩu hợp lệ, tối đa 72 byte.';
        }
        return [$email, $password, $errors];
    }

    private function limited(string $view, CustomerRateLimited $error, string $email, string $name = ''): void
    {
        header('Retry-After: ' . $error->retryAfter);
        $this->show($view, 429, ['form' => $error->getMessage()], $email, $name);
    }

    private function redirectCustomer(): void
    {
        header('Location: ' . $this->session->takeDestination(), true, 303);
    }

    private function show(string $view, int $status, array $errors = [], string $email = '', string $name = ''): void
    {
        http_response_code($status);
        $this->render('auth/' . $view . '.php', [
            'pageTitle' => $view === 'register' ? 'Đăng ký tài khoản' : 'Đăng nhập',
            'csrf' => $this->session->csrf(), 'errors' => $errors, 'email' => $email, 'name' => $name,
        ]);
    }
}
