<?php

declare(strict_types=1);

/**
 * کنترلر لاغر (Thin Controller) — فقط درخواست را می‌گیرد و به سرویس می‌دهد.
 * نه اعتبارسنجی، نه SQL، نه پرداخت: هیچ منطق کسب‌وکاری اینجا نیست.
 */
final class OrderController
{
    public function __construct(
        private readonly OrderService $orders,
    ) {
    }

    /** شبیه‌سازی اکشن «ثبت سفارش» */
    public function store(string $customer, int $productId, int $qty): string
    {
        try {
            $orderId = $this->orders->placeOrder($customer, $productId, $qty);

            return "سفارش {$orderId} با موفقیت ثبت شد.";
        } catch (InvalidArgumentException|DomainException $e) {
            // خطای کسب‌وکار → پاسخ مناسب به کاربر (در وب: 422)
            return 'خطا در ثبت سفارش: ' . $e->getMessage();
        }
    }
}
