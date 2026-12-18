<?php

declare(strict_types=1);

/** درخواست ساده‌ی CLI: مسیر و متد را شبیه‌سازی می‌کند */
final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
    ) {
    }
}
