<?php

interface LeadSubmissionRepositoryInterface
{
    public function create(array $data): int;
}
