<?php

class CheckoutController extends BaseController
{
    public function __construct(
        LayoutServiceInterface $layoutService,
        SeoMetaServiceInterface $seoMetaService,
        private CartServiceInterface $cartService,
        private OrderServiceInterface $orderService,
        private ProductServiceInterface $productService,
        private ProductVariantServiceInterface $variantService,
        private PromotionRepositoryInterface $promotions,
        private PromotionDisplayHelper $promotionDisplay,
        private CustomerSession $customerSession,
        private CustomerRepository $customers,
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
        $token = (string) ($_COOKIE['dkd_cart_token'] ?? '');
        $orderCode = trim((string) ($_GET['order'] ?? ''));
        $completedOrder = null;

        if ($orderCode !== '') {
            try {
                $completedOrder = $this->orderService->getOrderByCode($orderCode);
            } catch (NotFoundException) {
                $completedOrder = null;
            }
        }

        $buyNow = null;
        if ($completedOrder === null && !empty($_GET['buy_now'])) {
            $pgId = (int) ($_GET['product_group'] ?? 0);
            $vgId = (int) ($_GET['variant_group'] ?? 0) ?: null;
            $qty = max(1, (int) ($_GET['qty'] ?? 1));
            $product = $pgId > 0 ? $this->productService->findProductByGroup($pgId, $language) : null;

            if ($product !== null) {
                $variants = $this->variantService->getVariantsByProductGroup($pgId, $language, onlyActive: true);
                $selectedVariant = null;
                foreach ($variants as $v) {
                    if ($vgId !== null && $v->variantGroupId === $vgId) {
                        $selectedVariant = $v;
                        break;
                    }
                }
                if ($selectedVariant === null && $variants !== []) {
                    foreach ($variants as $v) {
                        if ($v->group->stockQuantity > 0) {
                            $selectedVariant = $v;
                            break;
                        }
                    }
                    $selectedVariant ??= $variants[0];
                }
                $resolvedVgId = $selectedVariant?->variantGroupId ?? $vgId;
                $maxStock = $selectedVariant !== null ? $selectedVariant->group->stockQuantity : $product->group->stockQuantity;
                if ($maxStock <= 0) {
                    header('Location: ' . entity_url($product));
                    exit;
                }
                $qty = min($qty, $maxStock);

                $directItem = new CartItem(
                    productGroupId: $pgId,
                    variantGroupId: $resolvedVgId,
                    quantity: $qty,
                    product: $product,
                    variant: $selectedVariant
                );
                $summary = [
                    'items' => [$directItem],
                    'totalQuantity' => $qty,
                    'subtotal' => $directItem->getLineTotal(),
                ];
                $variantsByProductGroup = [$pgId => $variants];
                $buyNow = [
                    'product_group_id' => $pgId,
                    'variant_group_id' => $resolvedVgId,
                    'quantity' => $qty,
                ];
            }
        }

        if ($buyNow === null) {
            $summary = $this->cartService->withCurrentCart(
                fn(int $cartId): array => $this->cartService->getSummaryByCartId($cartId, $language)
            );
            $variantsByProductGroup = [];
            foreach ($summary['items'] as $cartItem) {
                $pgId = $cartItem->productGroupId;
                if (!isset($variantsByProductGroup[$pgId])) {
                    $variantsByProductGroup[$pgId] = $this->variantService->getVariantsByProductGroup($pgId, $language, onlyActive: true);
                }
            }
        }

        $checkoutError = $_SESSION['_checkout_error'] ?? null;
        $oldInput = $_SESSION['_checkout_old'] ?? [];
        unset($_SESSION['_checkout_error'], $_SESSION['_checkout_old']);

        $loggedInCustomer = $this->customerSession->currentCustomer();
        $walletOwnerHash = $loggedInCustomer !== null ? hash('sha256', 'customer:' . $loggedInCustomer->id) : '';
        $savedAddresses = $loggedInCustomer !== null ? $this->customers->listAddresses($loggedInCustomer->id) : [];

        // Auto-prefill checkout fields from default saved address / customer profile when not returning from validation error
        if (empty($oldInput) && $loggedInCustomer !== null) {
            $defaultAddr = $savedAddresses[0] ?? null;
            $oldInput = [
                'customer_name' => (string) ($defaultAddr['recipient_name'] ?? $loggedInCustomer->fullName),
                'customer_phone_country' => (string) ($defaultAddr['phone_country'] ?? '+84'),
                'customer_phone' => (string) ($defaultAddr['phone'] ?? $loggedInCustomer->phone),
                'customer_email' => $loggedInCustomer->email,
                'shipping_admin_address' => (string) ($defaultAddr['admin_address'] ?? ''),
                'shipping_address' => (string) ($defaultAddr['detail_address'] ?? ''),
            ];
        }

        $this->render('checkout.php', [
            'savedAddresses' => $savedAddresses,
            'voucherOptions' => $completedOrder === null && $summary['items'] && $walletOwnerHash !== ''
                ? $this->promotions->listPublicPromotions($walletOwnerHash, true)
                : [],
            'voucherProductNames' => $completedOrder === null && $summary['items']
                ? ($this->promotions->loadScopeOptions()['product_group'] ?? [])
                : [],
            'promotionDisplay' => $this->promotionDisplay,
            'summary' => $summary,
            'variantsByProductGroup' => $variantsByProductGroup,
            'buyNow' => $buyNow,
            'completedOrder' => $completedOrder,
            'checkoutError' => is_string($checkoutError) ? $checkoutError : null,
            'oldInput' => is_array($oldInput) ? $oldInput : [],
            'currentLanguage' => $language,
            'idempotencyKey' => bin2hex(random_bytes(16)),
        ], pageKey: 'thanh-toan');
    }

    public function store(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $language = RequestLanguage::current();
        $input = $_POST;
        if (isset($input['voucher_choice'])) {
            $input['voucher_code'] = $input['voucher_choice'];
        }
        if (isset($input['shipping_voucher_choice'])) {
            $input['shipping_voucher_code'] = $input['shipping_voucher_choice'];
        }
        $isBuyNow = !empty($_POST['buy_now']);
        $customer = $this->customerSession->currentCustomer();
        $input['customer_id'] = $customer !== null ? $customer->id : null;
        try {
            if ($isBuyNow) {
                $pgId = (int) ($_POST['product_group_id'] ?? 0);
                $vgId = (int) ($_POST['variant_group_id'] ?? 0) ?: null;
                $qty = max(1, (int) ($_POST['quantity'] ?? 1));
                $order = $this->orderService->createDirectOrder($pgId, $vgId, $qty, $input, $language, walletToken: GuestCartCookie::readCartToken());
            } else {
                $cartKey = $customer !== null ? ('customer:' . $customer->id) : GuestCartCookie::readCartToken();
                $order = $this->orderService->createFromCart($cartKey, $input, $language);
            }
            header('Location: ' . public_url('/thanh-toan', $language) . '?order=' . rawurlencode($order->orderCode));
            exit;
        } catch (AppException|InvalidArgumentException $e) {
            $_SESSION['_checkout_error'] = $e->getMessage();
            $_SESSION['_checkout_old'] = [
                'customer_name' => (string) ($_POST['customer_name'] ?? ''),
                'shipping_voucher_code' => is_string($input['shipping_voucher_code'] ?? null) ? $input['shipping_voucher_code'] : '',
                'voucher_code' => is_string($input['voucher_code'] ?? null) ? $input['voucher_code'] : '',
                'customer_phone_country' => (string) ($_POST['customer_phone_country'] ?? ''),
                'customer_phone' => (string) ($_POST['customer_phone'] ?? ''),
                'customer_email' => (string) ($_POST['customer_email'] ?? ''),
                'shipping_admin_address' => (string) ($_POST['shipping_admin_address'] ?? ''),
                'shipping_address' => (string) ($_POST['shipping_address'] ?? ''),
                'note' => (string) ($_POST['note'] ?? ''),
            ];
            $backUrl = public_url('/thanh-toan', $language);
            if ($isBuyNow) {
                $backUrl .= '?' . http_build_query([
                    'buy_now' => 1,
                    'product_group' => (int) ($_POST['product_group_id'] ?? 0),
                    'variant_group' => (int) ($_POST['variant_group_id'] ?? 0),
                    'qty' => max(1, (int) ($_POST['quantity'] ?? 1)),
                ]);
            }
            header('Location: ' . $backUrl);
            exit;
        }
    }
}
