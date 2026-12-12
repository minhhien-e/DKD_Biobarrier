<?php

trait GroupedContentRepository
{
    public function create(array $data): int
    {
        return PdoTransaction::run($this->pdo, function () use ($data): int {
            $groupData = $this->takeGroupData($data);
            $createdGroupId = null;
            if (!isset($data['group_id'])) {
                $data['group_id'] = $createdGroupId = $this->createGroup($groupData);
            }

            try {
                return parent::create($data);
            } catch (Throwable $exception) {
                if ($createdGroupId !== null && $this->pdo->inTransaction()) {
                    $statement = $this->pdo->prepare("DELETE FROM `{$this->groupTable}` WHERE id = :id");
                    $statement->execute(['id' => $createdGroupId]);
                }
                if ($exception instanceof PDOException && (int) ($exception->errorInfo[1] ?? 0) === 1062
                    && str_contains((string) ($exception->errorInfo[2] ?? ''), '_group_language')) {
                    $message = Translator::translate('translation.duplicate');
                    throw new ValidationException($message, ['language_code' => $message]);
                }
                throw $exception;
            }
        });
    }

    /** @return list<BaseEntity> */
    public function findTranslations(int $groupId): array
    {
        return $this->findRows("WHERE `{$this->table}`.group_id = :group_id", ['group_id' => $groupId]);
    }

    protected function takeGroupData(array &$data): array
    {
        return [];
    }

    private function createGroup(array $values): int
    {
        $columns = implode(', ', array_keys($values));
        $parameters = implode(', ', array_fill(0, count($values), '?'));
        $statement = $this->pdo->prepare("INSERT INTO `{$this->groupTable}` ({$columns}) VALUES ({$parameters})");
        $statement->execute(array_values($values));

        return (int) $this->pdo->lastInsertId();
    }
}
