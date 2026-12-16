<?php

class VoucherController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layout,
        SeoMetaServiceInterface $seo,
        private PromotionRepositoryInterface $promotions,
        private PromotionDisplayHelper $promotionDisplay,
        private PromotionEngine $promotionEngine,
        private CustomerSession $customerSession,
        SeoSchemaService $schemas,
        BreadcrumbService $breadcrumbs
    ) {
        parent::__construct($layout, $seo, $schemas, $breadcrumbs);
    }

    public function index(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['voucher_csrf'] ??= bin2hex(random_bytes(32));
        $notice = $_SESSION['voucher_notice'] ?? '';
        unset($_SESSION['voucher_notice']);

        $customer = $this->customerSession->currentCustomer();
        $ownerHash = $customer !== null ? hash('sha256', 'customer:' . $customer->id) : '';
        $scopes = $this->promotions->loadScopeOptions();

        $this->render('vouchers.php', [
            'notice' => $notice,
            'pageTitle' => 'Kho voucher · ' . APP_NAME,
            'options' => $this->promotions->listPublicPromotions($ownerHash),
            'productNames' => $scopes['product_group'] ?? [],
            'promotionDisplay' => $this->promotionDisplay,
            'isLoggedIn' => $customer !== null,
            'savedOnly' => ($_GET['tab'] ?? '') === 'saved',
            'csrf' => $_SESSION['voucher_csrf'],
        ]);
    }

    public function save(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $customer = $this->customerSession->currentCustomer();
        if ($customer === null) {
            $_SESSION['voucher_notice'] = 'Vui lòng đăng nhập để lưu voucher vào ví.';
            header('Location: ' . public_url('/dang-nhap') . '?' . http_build_query(['return' => public_url('/voucher')]), true, 303);
            return;
        }
        if (!isset($_SESSION['voucher_csrf']) || !is_string($_POST['csrf'] ?? null)
            || !hash_equals($_SESSION['voucher_csrf'], $_POST['csrf'])) {
            http_response_code(403);
            return;
        }
        $id = (int) ($_POST['id'] ?? 0);
        $ownerHash = hash('sha256', 'customer:' . $customer->id);
        $this->promotions->saveToWallet($ownerHash, $id);
        $_SESSION['voucher_notice'] = 'Đã lưu voucher vào ví của bạn.';
        header('Location: ' . public_url('/voucher') . '#voucher-' . $id, true, 303);
    }

    public function preview(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $payload = json_decode((string) file_get_contents('php://input'), true) ?: $_POST;
        $codes = array_values(array_unique(array_filter(array_map(
            static fn($c): string => strtoupper(trim((string) $c)),
            (array) ($payload['codes'] ?? [])
        ))));
        $rawItems = (array) ($payload['items'] ?? []);
        $shippingFee = max(0, (int) ($payload['shipping_fee'] ?? SHIPPING_FEE_VND));
        $lang = (string) ($payload['lang'] ?? RequestLanguage::current());

        $pgIds = array_map(static fn(array $r): int => (int) ($r['product_group_id'] ?? 0), $rawItems);
        $catMap = $this->promotions->getCategoryGroupMap($pgIds);

        $contextItems = [];
        $subtotal = 0;
        foreach ($rawItems as $idx => $row) {
            $unit = max(0, (int) ($row['unit_price_vnd'] ?? 0));
            $qty = max(1, (int) ($row['quantity'] ?? 1));
            $subtotal += $unit * $qty;
            $pgId = (int) ($row['product_group_id'] ?? 0);
            $contextItems[] = new OrderContextItem(
                productGroupId: $pgId,
                variantGroupId: (int) ($row['variant_group_id'] ?? 0),
                sku: '',
                name: (string) ($row['name'] ?? ''),
                unitPriceVnd: $unit,
                quantity: $qty,
                categoryGroupIds: $catMap[$pgId] ?? [],
                index: (int) $idx
            );
        }

        $context = new OrderContext(items: $contextItems, shippingFeeVnd: $shippingFee);
        $totalDiscount = 0;
        $shippingDiscount = 0;
        $errors = [];

        foreach ($codes as $code) {
            $result = $this->promotionEngine->apply($code, $context, false);
            if ($result->applied && $result->discountResult !== null) {
                $totalDiscount += $result->discountResult->totalDiscountVnd();
                $shippingDiscount += $result->discountResult->shippingDiscountAmountVnd;
            } else {
                $errors[] = $code . ': ' . ($result->rejectionReason ?: 'Không áp dụng được.');
            }
        }

        $finalTotal = max(0, $subtotal + $shippingFee - $totalDiscount);
        echo json_encode([
            'applied' => $totalDiscount > 0 && $errors === [],
            'discount_vnd' => $totalDiscount,
            'shipping_discount_vnd' => $shippingDiscount,
            'total_vnd' => $finalTotal,
            'formatted_discount' => CurrencyConverter::formatFromVnd($totalDiscount, $lang),
            'formatted_total' => CurrencyConverter::formatFromVnd($finalTotal, $lang),
            'errors' => $errors,
        ], JSON_UNESCAPED_UNICODE);
    }
}
