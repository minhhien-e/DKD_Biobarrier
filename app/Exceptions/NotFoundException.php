<?php

class NotFoundException extends AppException
{
    public function __construct(string $resource, string|int $identifier, string $instance = '')
    {
        parent::__construct(
            detail: "{$resource} không tồn tại: {$identifier}",
            status: 404,
            type: 'https://dkdbiobarrier.com/problems/not-found',
            title: 'Không tìm thấy tài nguyên',
            instance: $instance
        );
    }
}
