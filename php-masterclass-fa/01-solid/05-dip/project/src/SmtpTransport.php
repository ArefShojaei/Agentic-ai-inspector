<?php

declare(strict_types=1);

/** زیرساخت SMTP (شبیه‌سازی) — جزئیات سطح‌پایین */
final class SmtpTransport
{
    public function __construct(
        public readonly string $host = 'smtp.shop.ir',
        public readonly int $port = 587,
    ) {
    }

    public function deliver(string $to, string $body): bool
    {
        // در پروژه‌ی واقعی: اتصال سوکت، احراز هویت و ...
        return str_contains($to, '@');
    }
}
