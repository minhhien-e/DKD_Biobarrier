<?php

final readonly class BreadcrumbItem
{
    public function __construct(public string $label, public string $url)
    {
    }
}
