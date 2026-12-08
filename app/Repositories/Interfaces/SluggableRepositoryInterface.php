<?php

interface SluggableRepositoryInterface
{
    public function findBySlug(string $slug): ?object;
}
