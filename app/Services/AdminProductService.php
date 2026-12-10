<?php

class AdminProductService
{
    private const SLUG_CONFLICT = 'Slug này đã được sử dụng. Vui lòng chọn slug khác.';

    public function __construct(
        private AdminProductRepositoryInterface $productRepository,
        private CategoryRepositoryInterface $categoryRepository
    ) {
    }

    /** @return array{slug: string, error: ?string} */
    public function checkSlug(mixed $name, mixed $slug, ?int $productId = null): array
    {
        $candidate = $this->resolveSlug($name, $slug);

        return [
            'slug' => $candidate,
            'error' => $this->slugConflict($candidate, $productId),
        ];
    }

    public function validatedSlug(mixed $name, mixed $slug, ?int $productId = null): string
    {
        $result = $this->checkSlug($name, $slug, $productId);
        if ($result['error'] !== null) {
            throw new ValidationException($result['error'], ['slug' => $result['error']]);
        }

        return $result['slug'];
    }

    public function save(array $data, ?int $id = null): int
    {
        try {
            if ($id === null) {
                return $this->productRepository->create($data);
            }

            $this->productRepository->update($id, $data);
            return $id;
        } catch (PDOException $exception) {
            if ((int) ($exception->errorInfo[1] ?? 0) !== 1062) {
                throw $exception;
            }
            throw new ValidationException(self::SLUG_CONFLICT, ['slug' => self::SLUG_CONFLICT]);
        }
    }

    /**
     * Cập nhật hàng loạt theo đúng các field gửi lên (chỉ cho phép các cột hợp lệ).
     *
     * @param array<int, mixed> $items
     */
    public function batchUpdate(array $items): int
    {
        $allowedCast = [
            'is_hot' => static fn(mixed $v): int => !empty($v) ? 1 : 0,
            'is_new' => static fn(mixed $v): int => !empty($v) ? 1 : 0,
            'price' => static fn(mixed $v): float => max(0.0, (float) $v),
            'category_id' => static fn(mixed $v): ?int => ((int) $v) > 0 ? (int) $v : null,
        ];

        $normalized = [];
        foreach ($items as $row) {
            if (!is_array($row)) {
                continue;
            }
            $id = (int) ($row['id'] ?? 0);
            if ($id <= 0) {
                continue;
            }

            $fields = [];
            foreach ($row as $key => $value) {
                if (isset($allowedCast[$key])) {
                    $fields[$key] = $allowedCast[$key]($value);
                }
            }

            if ($fields !== []) {
                $normalized[] = ['id' => $id, 'fields' => $fields];
            }
        }

        return $this->productRepository->batchUpdate($normalized);
    }

    private function resolveSlug(mixed $name, mixed $slug): string
    {
        if (!is_string($name) || trim($name) === '' || mb_strlen(trim($name), 'UTF-8') > 255) {
            throw new ValidationException('Tên sản phẩm không hợp lệ.', ['name' => 'Nhập tên sản phẩm tối đa 255 ký tự.']);
        }

        if (!is_string($slug)) {
            throw new ValidationException('Slug không hợp lệ.', ['slug' => 'Slug phải là chuỗi ký tự.']);
        }
        $candidate = trim($slug) ?: SlugGenerator::fromText($name);
        if (strlen($candidate) > 255 || !preg_match('/^[a-z0-9][a-z0-9._-]*$/iD', $candidate)) {
            throw new ValidationException('Slug không hợp lệ.', ['slug' => 'Chỉ dùng chữ không dấu, số, dấu chấm, gạch dưới và gạch ngang. Tối đa 255 ký tự.']);
        }

        return $candidate;
    }

    private function slugConflict(string $slug, ?int $productId): ?string
    {
        if (
            in_array(strtolower($slug), ['admin', 'gioi-thieu', 'san-pham', 'index.php', 'robots.txt'], true)
            || $this->categoryRepository->findBySlug($slug) !== null
        ) {
            return self::SLUG_CONFLICT;
        }

        $product = $this->productRepository->findBySlug($slug);

        return $product !== null && $product->id !== $productId ? self::SLUG_CONFLICT : null;
    }
}
