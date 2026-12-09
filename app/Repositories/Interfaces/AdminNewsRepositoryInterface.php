<?php

interface AdminNewsRepositoryInterface extends ReadableRepositoryInterface, WritableRepositoryInterface
{
    public function findById(int $id): ?News;
}
