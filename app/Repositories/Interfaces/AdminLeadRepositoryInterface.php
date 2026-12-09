<?php

interface AdminLeadRepositoryInterface
{
    public function findAll(): array;

    public function updateStatus(int $id, string $status): bool;

    public function delete(int $id): bool;
}
