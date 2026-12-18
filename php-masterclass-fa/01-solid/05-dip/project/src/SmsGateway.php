<?php

declare(strict_types=1);

/** درگاه پیامکی (شبیه‌سازی) — جزئیات سطح‌پایین */
final class SmsGateway
{
    public function __construct(
        public readonly string $apiKey = 'SMS-KEY-****',
        public readonly string $senderNumber = '۵۰۰۰۱۲۳۴',
    ) {
    }

    public function push(string $mobile, string $text): bool
    {
        // در پروژه‌ی واقعی: cURL به وب‌سرویس اپراتور
        return str_starts_with($mobile, '09') && strlen($mobile) === 11;
    }
}
