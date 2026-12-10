<?php

class ValidationException extends AppException
{
    /** @param array<string, string> $errors */
    public function __construct(
        string $detail,
        array $errors = [],
        string $instance = ''
    )
    {
        parent::__construct(
            detail: $detail,
            status: 422,
            type: 'https://dkdbiobarrier.com/problems/validation-error',
            title: 'Dữ liệu nhập không hợp lệ',
            instance: $instance,
            errors: $errors
        );
    }
}
