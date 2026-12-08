<?php

interface ReadableRepositoryInterface
{
    public function findAll(?int $limit = null): array;

    public function findById(int $id): ?object;
}
