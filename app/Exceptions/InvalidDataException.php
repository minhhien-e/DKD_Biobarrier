<?php

class InvalidDataException extends AppException
{
    public function __construct(string $detail, string $instance = '')
    {
        parent::__construct(
            detail: $detail,
            status: 400,
            type: 'https://dkdbiobarrier.com/problems/invalid-data',
            title: 'Dữ liệu không phù hợp',
            instance: $instance
        );
    }
}
