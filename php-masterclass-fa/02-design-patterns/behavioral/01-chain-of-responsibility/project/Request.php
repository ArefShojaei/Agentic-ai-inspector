<?php

declare(strict_types=1);

/** درخواست ورودی شبیه‌سازی‌شده (بدون فریم‌ورک) */
final class Request
{
    public function __construct(
        public readonly string $path,
        public readonly string $token = '',
        public readonly string $origin = '',
        public readonly string $ip = '127.0.0.1',
    ) {
    }
}
