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
 * پرداخت با کیف پول — جايگزین/مکمل درگاه
 */
final class WalletPayment
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly OrderService $orders,
    ) {
    }

    public function pay(int $userId, int $orderId): array
    {
        $order = $this->orders->findOrFail($orderId);

        if ($order['status'] !== OrderStatus::PENDING) {
            throw ValidationException::withErrors(['order' => ['این سفارش قبلاً پرداخت/لغو شده است.']]);
        }

        // برداشت داخل شرط موجودیِ WalletService انجام می‌شود
        $this->wallet->withdraw($userId, (int) $order['total'], 'order_payment', $orderId, "پرداخت سفارش #{$orderId}");

        return $this->orders->updateStatus($orderId, OrderStatus::PAID);
    }
}
