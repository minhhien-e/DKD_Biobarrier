<?php

abstract class BaseTreePdoRepository extends BasePdoRepository
{
    public function create(array $data): int
    {
        return $this->withValidParent($data['parent_id'] ?? null, null, fn(): int => parent::create($data));
    }

    public function update(int $id, array $data): bool
    {
        return $this->withValidParent($data['parent_id'] ?? null, $id, fn(): bool => parent::update($id, $data));
    }

    private function withValidParent(?int $parentId, ?int $categoryId, callable $save): int|bool
    {
        if ($parentId === null) {
            return $save();
        }

        return PdoTransaction::run($this->pdo, function () use ($parentId, $categoryId, $save): int|bool {
            // Serialize parent changes so simultaneous moves cannot form a cycle.
            $parents = $this->pdo->query("SELECT id, parent_id FROM `{$this->table}` ORDER BY id FOR UPDATE")
                ->fetchAll(PDO::FETCH_KEY_PAIR);

            if (!array_key_exists($parentId, $parents)) {
                throw new ValidationException('Danh mục cha không tồn tại.', ['parent_id' => 'Hãy chọn một danh mục hiện có.']);
            }

            while ($parentId !== null) {
                if ($parentId === $categoryId || !array_key_exists($parentId, $parents)) {
                    $message = 'Không thể chọn chính danh mục này hoặc danh mục con làm danh mục cha.';
                    throw new ValidationException($message, ['parent_id' => $message]);
                }

                $nextId = $parents[$parentId];
                unset($parents[$parentId]);
                $parentId = $nextId !== null ? (int) $nextId : null;
            }

            return $save();
        });
    }
}
