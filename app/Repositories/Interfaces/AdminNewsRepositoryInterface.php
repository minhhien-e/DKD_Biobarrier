<?php

interface AdminNewsRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?News;

    /** @return News[] */
    public function search(string $term): array;
}
