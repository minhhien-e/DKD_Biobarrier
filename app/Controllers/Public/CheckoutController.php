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
                    $selectedVariant = $variants[0];
                }
                $resolvedVgId = $selectedVariant?->variantGroupId ?? $vgId;
                $maxStock = $selectedVariant !== null ? $selectedVariant->group->stockQuantity : $product->group->stockQuantity;
                if ($maxStock > 0) {
                    $qty = min($qty, $maxStock);
                }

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
            $summary = $this->cartService->getSummary($token, $language);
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

        $this->render('checkout.php', [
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
        $isBuyNow = !empty($_POST['buy_now']);
        try {
            if ($isBuyNow) {
                $pgId = (int) ($_POST['product_group_id'] ?? 0);
                $vgId = (int) ($_POST['variant_group_id'] ?? 0) ?: null;
                $qty = max(1, (int) ($_POST['quantity'] ?? 1));
                $order = $this->orderService->createDirectOrder($pgId, $vgId, $qty, $_POST, $language);
            } else {
                $order = $this->orderService->createFromCart((string) ($_COOKIE['dkd_cart_token'] ?? ''), $_POST, $language);
            }
            header('Location: ' . public_url('/thanh-toan', $language) . '?order=' . rawurlencode($order->orderCode));
            exit;
        } catch (AppException|InvalidArgumentException $e) {
            $_SESSION['_checkout_error'] = $e->getMessage();
            $_SESSION['_checkout_old'] = [
                'customer_name' => (string) ($_POST['customer_name'] ?? ''),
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
