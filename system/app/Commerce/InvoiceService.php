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
 * فاکتور (Invoice System)
 * بعد از پرداخت موفق صادر می‌شود و شماره‌ی یکتای ترتیبی دارد.
 */
final class InvoiceService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /** صدور فاکتور برای سفارشِ پرداخت‌شده */
    public function issueForOrder(array $order): array
    {
        if ($order['status'] !== OrderStatus::PAID) {
            throw ValidationException::withErrors(['order' => ['فاکتور فقط برای سفارش پرداخت‌شده صادر می‌شود.']]);
        }

        $number = $this->nextNumber();

        $this->connection->execute(
            'INSERT INTO invoices (number, order_id, user_id, total, issued_at)
             VALUES (?, ?, ?, ?, datetime(\'now\'))',
            [$number, $order['id'], $order['user_id'], $order['total']]
        );

        return [
            'invoice_number' => $number,
            'order_id' => $order['id'],
            'total' => $order['total'],
            'issued_at' => date('Y-m-d H:i:s'),
        ];
    }

    /** شماره‌گذاری: 1405-0001, 1405-0002 ... */
    private function nextNumber(): string
    {
        $count = (int) ($this->connection->selectOne('SELECT COUNT(*) AS c FROM invoices')['c'] ?? 0) + 1;
        return date('Y') . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }

    public function forOrder(int $orderId): ?array
    {
        return $this->connection->selectOne('SELECT * FROM invoices WHERE order_id = ?', [$orderId]);
    }
}
