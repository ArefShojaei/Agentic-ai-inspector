<?php

declare(strict_types=1);

/**
 * هدف (Target): قرارداد واحدی که کل سامانه‌ی فروشگاه با آن کار می‌کند.
 * مبالغ همیشه «ریال» هستند — نرمال‌سازی واحد پول، بخشی از نقش هم‌سازهاست.
 */
interface PaymentGateway
{
    /** شارژ مبلغ (ریال) با توضیح تراکنش */
    public function charge(int $amountRial, string $description): PaymentResult;

    /** بازگشت وجه با شناسه‌ی پیگیری */
    public function refund(string $referenceId): PaymentResult;

    /** نام درگاه برای گزارش‌ها */
    public function name(): string;
}
