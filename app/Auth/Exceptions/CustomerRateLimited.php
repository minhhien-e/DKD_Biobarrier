<?php

final class CustomerRateLimited extends RuntimeException
{
    public function __construct(public readonly int $retryAfter)
    {
        parent::__construct("Đã đạt giới hạn. Vui lòng thử lại sau {$retryAfter} giây.");
    }
}
