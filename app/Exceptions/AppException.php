<?php

abstract class AppException extends RuntimeException
{
    public function __construct(
        string $detail,
        private int $status,
        private string $type,
        private string $title,
        private string $instance = '',
        private array $errors = []
    ) {
        parent::__construct($detail);
        $this->instance = $instance !== ''
            ? $instance
            : (string) ($_SERVER['REQUEST_URI'] ?? '');
    }

    public function detail(): string
    {
        return $this->getMessage();
    }

    public function status(): int
    {
        return $this->status;
    }

    public function type(): string
    {
        return $this->type;
    }

    public function title(): string
    {
        return $this->title;
    }

    public function instance(): string
    {
        return $this->instance;
    }

    /** @return array<string, mixed> */
    public function errors(): array
    {
        return $this->errors;
    }

    /** @return array<string, mixed> */
    public function toProblemDetails(): array
    {
        $problem = [
            'type' => $this->type,
            'title' => $this->title,
            'status' => $this->status,
            'detail' => $this->detail(),
        ];

        if ($this->instance !== '') {
            $problem['instance'] = $this->instance;
        }

        if ($this->errors !== []) {
            $problem['errors'] = $this->errors;
        }

        return $problem;
    }
}
