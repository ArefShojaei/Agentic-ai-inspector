<?php

declare(strict_types=1);

/**
 * درگاه پرداخت (fake) — در دنیای واقعی این کلاس با سرویس بانکی/زرین‌پال حرف می‌زند.
 * چون وابستگی از طریق Interface است، در تست می‌توان جایگزین ساخت.
 */
interface PaymentGateway
{
    /** پرداخت مبلغ؛ اگر ناموفق باشد استثنا می‌دهد */
    public function charge(string $customer, float $amount): string;
}
