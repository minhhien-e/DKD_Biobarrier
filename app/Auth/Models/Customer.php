<?php

final class Customer extends BaseEntity
{
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['full_name'],
            (string) $row['status'],
            (int) $row['session_version'],
            (string) ($row['email'] ?? ''),
            (string) ($row['created_at'] ?? ''),
            (string) ($row['phone'] ?? '')
        );
    }

    public function __construct(
        int $id,
        public readonly string $fullName,
        public readonly string $status,
        public readonly int $sessionVersion,
        public readonly string $email = '',
        public readonly string $createdAt = '',
        public readonly string $phone = ''
    ) {
        parent::__construct($id);
    }
}
