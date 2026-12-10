<?php

class SeoMetaRepository implements SeoMetaRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findForTarget(SeoSchemaType $type, string $key): ?SeoMeta
    {
        $statement = $this->pdo->prepare('SELECT * FROM seo_metas WHERE type = :type AND target_key = :target_key');
        $statement->execute([':type' => $type->value, ':target_key' => $key]);
        $row = $statement->fetch();
        if ($row === false) {
            return null;
        }

        return new SeoMeta(
            id: (int) $row['id'],
            targetKey: $row['target_key'],
            title: $row['title'],
            description: $row['description'],
            canonicalUrl: $row['canonical_url'],
            robots: $row['robots'],
            ogTitle: $row['og_title'],
            ogDescription: $row['og_description'],
            ogImage: $row['og_image'],
            isActive: (int) $row['is_active'] === 1,
            type: $type
        );
    }

    public function saveForTarget(SeoSchemaType $type, string $key, array $data): bool
    {
        $statement = $this->pdo->prepare(
            'INSERT INTO seo_metas (type, target_key, title, description, canonical_url, robots, og_title, og_description, og_image, is_active)
             VALUES (:type, :target_key, :title, :description, :canonical_url, :robots, :og_title, :og_description, :og_image, :is_active) AS incoming
             ON DUPLICATE KEY UPDATE title = incoming.title, description = incoming.description,
                 canonical_url = incoming.canonical_url, robots = incoming.robots, og_title = incoming.og_title,
                 og_description = incoming.og_description, og_image = incoming.og_image, is_active = incoming.is_active'
        );

        return $statement->execute(['type' => $type->value, 'target_key' => $key] + $data);
    }
}
