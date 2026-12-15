<?php

class CartController
{
    private const COOKIE_NAME = 'dkd_cart_token';
    private const COOKIE_TTL = 2592000; // 30 days

    public function __construct(
        private CartServiceInterface $cartService,
        private ProductVariantServiceInterface $variantService
    ) {
    }

    public function index(): void
    {
        $token = $this->readCartToken();
        if ($token === '') {
            $this->respondJson($this->formatSummary(['items' => [], 'totalQuantity' => 0, 'subtotal' => 0.0], $this->resolveLanguage()));
            return;
        }

        $language = $this->resolveLanguage();
        $this->respondJson($this->formatSummary($this->cartService->getSummary($token, $language), $language));
    }

    public function add(): void
    {
        $payload = $this->readJson();
        $groupId = (int) ($payload['product_group_id'] ?? 0);
        $variantGroupId = isset($payload['variant_group_id']) && (int) $payload['variant_group_id'] > 0
            ? (int) $payload['variant_group_id']
            : null;
        $quantity = max(1, (int) ($payload['quantity'] ?? 1));
        if ($groupId <= 0) {
            $this->respondJson(['ok' => false, 'message' => 'Sản phẩm không hợp lệ.'], 422);
            return;
        }

        $token = $this->ensureCartToken();
        $language = $this->resolveLanguage();

        try {
            $this->cartService->addProduct($token, $groupId, $quantity, $language, $variantGroupId);
        } catch (NotFoundException $e) {
            $this->respondJson(['ok' => false, 'message' => $e->getMessage()], 404);
            return;
        } catch (InvalidArgumentException $e) {
            $this->respondJson(['ok' => false, 'message' => $e->getMessage()], 422);
            return;
        }

        $this->respondJson($this->formatSummary($this->cartService->getSummary($token, $language), $language));
    }

    public function update(): void
    {
        $payload = $this->readJson();
        $groupId = (int) ($payload['product_group_id'] ?? 0);
        $variantGroupId = isset($payload['variant_group_id']) && (int) $payload['variant_group_id'] > 0
            ? (int) $payload['variant_group_id']
            : null;
        $quantity = (int) ($payload['quantity'] ?? 0);
        if ($groupId <= 0) {
            $this->respondJson(['ok' => false, 'message' => 'Sản phẩm không hợp lệ.'], 422);
            return;
        }

        $token = $this->readCartToken();
        $language = $this->resolveLanguage();
        $newVariantGroupId = isset($payload['new_variant_group_id']) && (int) $payload['new_variant_group_id'] > 0
            ? (int) $payload['new_variant_group_id']
            : null;
        if ($token !== '') {
            if ($newVariantGroupId !== null && $newVariantGroupId !== $variantGroupId) {
                $this->cartService->switchVariant($token, $groupId, $variantGroupId, $newVariantGroupId, $language);
            } else {
                $this->cartService->updateQuantity($token, $groupId, $quantity, $variantGroupId);
            }
            $summary = $this->cartService->getSummary($token, $language);
        } else {
            $summary = ['items' => [], 'totalQuantity' => 0, 'subtotal' => 0.0];
        }

        $this->respondJson($this->formatSummary($summary, $language));
    }

    public function remove(): void
    {
        $payload = $this->readJson();
        $groupId = (int) ($payload['product_group_id'] ?? 0);
        $variantGroupId = isset($payload['variant_group_id']) && (int) $payload['variant_group_id'] > 0
            ? (int) $payload['variant_group_id']
            : null;
        if ($groupId <= 0) {
            $this->respondJson(['ok' => false, 'message' => 'Sản phẩm không hợp lệ.'], 422);
            return;
        }

        $token = $this->readCartToken();
        $language = $this->resolveLanguage();
        if ($token !== '') {
            $this->cartService->removeProduct($token, $groupId, $variantGroupId);
            $summary = $this->cartService->getSummary($token, $language);
        } else {
            $summary = ['items' => [], 'totalQuantity' => 0, 'subtotal' => 0.0];
        }

        $this->respondJson($this->formatSummary($summary, $language));
    }

    private function readCartToken(): string
    {
        $token = $_COOKIE[self::COOKIE_NAME] ?? '';
        return is_string($token) && preg_match('/^[a-f0-9]{32,64}$/', $token) ? $token : '';
    }

    private function ensureCartToken(): string
    {
        $token = $this->readCartToken();
        if ($token !== '') {
            return $token;
        }

        $token = bin2hex(random_bytes(32));
        setcookie(self::COOKIE_NAME, $token, [
            'expires' => time() + self::COOKIE_TTL,
            'path' => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;

        return $token;
    }

    private function resolveLanguage(): string
    {
        $lang = $_GET['lang'] ?? null;
        if (is_string($lang) && trim($lang) !== '') {
            return RequestLanguage::preferred($lang);
        }

        $header = $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? null;
        if (is_string($header) && trim($header) !== '') {
            return RequestLanguage::preferred($header);
        }

        return RequestLanguage::current();
    }

    /** @return array<string, mixed> */
    private function readJson(): array
    {
        $decoded = json_decode((string) file_get_contents('php://input'), true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @param array{items: CartItem[], totalQuantity: int, subtotal: float} $summary
     * @return array<string, mixed>
     */
    private function formatSummary(array $summary, string $language): array
    {
        $variantsCache = [];
        $items = array_map(function (CartItem $item) use ($language, &$variantsCache): array {
            $pgId = $item->productGroupId;
            if (!isset($variantsCache[$pgId])) {
                $variantsCache[$pgId] = array_map(
                    static fn(ProductVariant $v): array => [
                        'variant_group_id' => $v->variantGroupId,
                        'volume' => $v->getDisplayLabel(),
                        'attributes' => $v->attributes,
                        'formatted_price' => $v->price > 0 ? $v->getFormattedPrice() : '',
                        'stock_quantity' => $v->group->stockQuantity,
                    ],
                    $this->variantService->getVariantsByProductGroup($pgId, $language, onlyActive: true)
                );
            }

            return [
                'product_group_id' => $pgId,
                'variant_group_id' => $item->variantGroupId,
                'volume' => $item->variant?->getDisplayLabel() ?? '',
                'attributes' => $item->variant?->attributes ?? [],
                'variants' => $variantsCache[$pgId],
                'name' => $item->product?->name ?? '',
                'image' => $item->product?->image ?? '',
                'url' => $item->product !== null ? entity_url($item->product) : '#',
                'unit_price' => $item->getUnitPrice(),
                'formatted_unit_price' => $item->getFormattedUnitPrice($language),
                'line_total' => $item->getLineTotal(),
                'formatted_line_total' => $item->getFormattedLineTotal($language),
                'stock_quantity' => $item->getStockQuantity(),
                'quantity' => $item->quantity,
            ];
        }, $summary['items']);

        return [
            'ok' => true,
            'items' => $items,
            'totalQuantity' => $summary['totalQuantity'],
            'subtotal' => $summary['subtotal'],
            'formattedSubtotal' => Currency::format($summary['subtotal'], $language),
        ];
    }

    /** @param array<string, mixed> $payload */
    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}
