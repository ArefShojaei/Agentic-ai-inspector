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

/** درگاه شبیه‌سازی‌شده برای دمو/تست (شبیه‌سنج زرین‌پال) */
final class FakePaymentGateway implements PaymentGateway
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function initialize(int $orderId, int $amount, string $callbackUrl): array
    {
        // ثبت تراکنش در وضعیت initiated
        $this->connection->execute(
            'INSERT INTO payments (order_id, amount, gateway, authority, status, created_at)
             VALUES (?, ?, "fake", ?, "initiated", datetime(\'now\'))',
            [$orderId, $amount, 'fake-auth-' . bin2hex(random_bytes(8))]
        );

        return [
            'payment_url' => "https://fake-gateway.example/pay?order={$orderId}&amount={$amount}",
            'authority' => $this->connection->selectOne(
                'SELECT authority FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1',
                [$orderId]
            )['authority'] ?? null,
        ];
    }

    public function verify(string $paymentToken, int $expectedAmount): array
    {
        $payment = $this->connection->selectOne(
            'SELECT * FROM payments WHERE authority = ?',
            [$paymentToken]
        );

        if ($payment === null) {
            return ['ok' => false, 'error' => 'تراکنش یافت نشد.'];
        }

        if ((int) $payment['amount'] !== $expectedAmount) {
            $this->connection->execute('UPDATE payments SET status = "amount_mismatch" WHERE id = ?', [$payment['id']]);
            return ['ok' => false, 'error' => 'مبلغ تراکنش با سفارش نمی‌خواند.'];
        }

        $this->connection->execute('UPDATE payments SET status = "paid" WHERE id = ?', [$payment['id']]);

        return ['ok' => true, 'payment_id' => (int) $payment['id']];
    }
}
