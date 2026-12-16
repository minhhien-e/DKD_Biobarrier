<?php

class CartController
{
    public function __construct(
        private CartServiceInterface $cartService,
        private CartSummaryPresenter $presenter
    ) {
    }

    public function index(): void
    {
        $this->execute();
    }

    public function add(): void
    {
        $payload = $this->readJson();
        $this->execute(function (int $cartId, string $language) use ($payload): void {
            $this->cartService->addProduct($cartId, $this->productGroup($payload),
                max(1, (int)($payload['quantity'] ?? 1)), $language, $this->variant($payload));
        });
    }

    public function update(): void
    {
        $payload = $this->readJson();
        $this->execute(function (int $cartId, string $language) use ($payload): void {
            $group = $this->productGroup($payload);
            $old = $this->variant($payload);
            $new = $this->variant($payload, 'new_variant_group_id');
            if ($new !== null && $new !== $old) {
                $this->cartService->switchVariant($cartId, $group, $old, $new, $language);
            } else {
                $this->cartService->updateQuantity($cartId, $group, (int)($payload['quantity'] ?? 0), $old);
            }
        });
    }

    public function clear(): void
    {
        $this->execute(fn(int $cartId) => $this->cartService->clear($cartId));
    }

    public function remove(): void
    {
        $payload = $this->readJson();
        $this->execute(fn(int $cartId) => $this->cartService->removeProduct(
            $cartId, $this->productGroup($payload), $this->variant($payload)));
    }

    private function productGroup(array $payload): int
    {
        $id = (int)($payload['product_group_id'] ?? 0);
        if ($id <= 0) {
            throw new InvalidArgumentException('Invalid product group.');
        }
        return $id;
    }

    private function variant(array $payload, string $key = 'variant_group_id'): ?int
    {
        $id = (int)($payload[$key] ?? 0);
        return $id > 0 ? $id : null;
    }

    private function execute(?callable $edit = null): void
    {
        $language = $this->resolveLanguage();
        try {
            $result = $this->cartService->withCurrentCart(function (int $cartId) use ($edit, $language): array {
                if ($edit !== null) {
                    $edit($cartId, $language);
                }
                return $this->presenter->present($this->cartService->getSummaryByCartId($cartId, $language), $language);
            });
            $this->respondJson($result);
        } catch (NotFoundException $error) {
            $this->respondJson(['ok' => false, 'message' => $error->getMessage()], 404);
        } catch (InvalidArgumentException $error) {
            $this->respondJson(['ok' => false, 'message' => $error->getMessage()], 422);
        } catch (DomainException $error) {
            $this->respondJson(['ok' => false, 'message' => $error->getMessage()], 409);
        }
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

    /** @param array<string, mixed> $payload */
    private function respondJson(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    }
}
