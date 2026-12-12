<?php

class InvalidDataException extends AppException
{
    public function __construct(string $detail, string $instance = '')
    {
        parent::__construct(
            detail: $detail,
            status: 400,
            type: 'https://dkdbiobarrier.com/problems/invalid-data',
            title: Translator::translate('feedback.invalid_data_title'),
            instance: $instance
        );
    }
}
