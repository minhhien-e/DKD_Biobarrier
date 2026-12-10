<?php

class SeoSchemaRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findForTarget(SeoSchemaType $type, string $targetKey): ?SeoSchema
    {
        $statement = $this->pdo->prepare(
            'SELECT id, type, target_key, json_ld, is_active FROM seo_schema
             WHERE type = :type AND target_key = :target_key'
        );
        $statement->execute([':type' => $type->value, ':target_key' => $targetKey]);
        $row = $statement->fetch();

        return $row === false ? null : $this->hydrate($row);
    }

    public function saveForTarget(SeoSchemaType $type, string $targetKey, string $jsonLd): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO seo_schema (type, target_key, json_ld) VALUES (:type, :target_key, :json_ld)
             ON DUPLICATE KEY UPDATE json_ld = :updated_json_ld'
        );

        return $statement->execute([
            ':type' => $type->value,
            ':target_key' => $targetKey,
            ':json_ld' => $jsonLd,
            ':updated_json_ld' => $jsonLd,
        ]);
    }

    /** @return array<string, array<string, SeoSchema>> */
    public function findAllByTarget(): array
    {
        $entries = [];
        foreach ($this->pdo->query('SELECT id, type, target_key, json_ld, is_active FROM seo_schema') as $row) {
            $entries[$row['type']][$row['target_key']] = $this->hydrate($row);
        }
        return $entries;
    }

    public function deleteForTarget(SeoSchemaType $type, string $targetKey): bool
    {
        $statement = $this->pdo->prepare('DELETE FROM seo_schema WHERE type = ? AND target_key = ?');
        return $statement->execute([$type->value, $targetKey]);
    }

    private function hydrate(array $row): SeoSchema
    {
        return new SeoSchema(
            (int) $row['id'],
            SeoSchemaType::from($row['type']),
            $row['target_key'],
            $row['json_ld'],
            (int) $row['is_active'] === 1
        );
    }
}
