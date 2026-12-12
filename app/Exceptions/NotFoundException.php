<?php

class NotFoundException extends AppException
{
    public function __construct(string $resource, string|int $identifier, string $instance = '')
    {
        parent::__construct(
            detail: Translator::translate('feedback.not_found_detail', ['resource' => $resource, 'id' => $identifier]),
            status: 404,
            type: 'https://dkdbiobarrier.com/problems/not-found',
            title: Translator::translate('feedback.not_found_title'),
            instance: $instance
        );
    }
}
