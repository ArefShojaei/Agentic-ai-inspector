<?php

/**
 * سفارش، پرداخت، کیف پول و فاکتور (Order / Payment / Wallet / Invoice)
 * ------------------------------------------------------------------------
 * مهم‌ترین اصل مالی: «هر ریال باید ردیابی شود».
 *
 * Order: snapshot قیمت‌ها را نگه می‌دارد (قیمت روز، نه قیمت امروزِ دیتابیس)
 *   چون قیمت محصول بعداً عوض می‌شود ولی مبلغ سفارش ثابت است.
 *
 * Payment Gateway: قرارداد + پیاده‌سازی Fake برای دمو.
 *   در سیستم واقعی: زarinpal/IDPay همین interface را پیاده می‌کنند.
 *
 * Wallet: Ledger-محور!
 *  balance ستون مستقلِ قابل‌اتکا نیست؛
 *   هر تغییر = یک رکیف ledger (credit/debit) و balance = sum(ledger).
 *   این الگو (Double-Entry) حساب را قابل‌حساب‌رسی می‌کند.
 */

declare(strict_types=1);

namespace App\Commerce;

use App\Core\Events\EventDispatcher;
use App\Core\Events\GenericEvent;
use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;
use App\Utils\Logger\Logger;

/**
 * قرارداد درگاه پرداخت (Payment Gateway Contract)
 *
 * هر درگاه واقعی (زرین‌پال، IDPay، ...) فقط این را پیاده می‌کند؛
 * بقیه‌ی سیستم اصلاً نمی‌داند با کدام درگاه کار می‌کند (DIP).
 */
interface PaymentGateway
{
    /** شروع پرداخت — برمی‌گرداند: redirect url یا token درگاه */
    public function initialize(int $orderId, int $amount, string $callbackUrl): array;

    /** تأیید پرداخت بعد از بازگشت از درگاه (verify) */
    public function verify(string $paymentToken, int $expectedAmount): array;
}
