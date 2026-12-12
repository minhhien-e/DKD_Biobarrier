<?php

final class LanguageRepository implements LanguageRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function findAll(): array
    {
        $statement = $this->pdo->query('SELECT code, name, locale FROM languages ORDER BY code');

        return array_map(
            static fn(array $row): Language => new Language($row['code'], $row['name'], $row['locale']),
            $statement->fetchAll()
        );
    }
}
