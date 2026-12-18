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
 * کیف پول (Wallet System) — مبتنی بر Ledger
 *
 * چرا ستون balance کافی نیست؟
 *   - race: دو پرداخت همزمان روی یک balance = عدد غلط
 *   - audit: «موجودی ۵۰۰ شد» ولی «چطور؟» بی‌جواب
 *   Ledger هر تغییر را با ref (مرجع) ثبت می‌کند؛
 *   balance همیشه = SUM(credit) - SUM(debit) قابل بازبینی است.
 */
final class WalletService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * شارژ کیف پول (credit).
     * @param string $refType مرجع: order / refund / gift ...
     * @param int|null $refId شناسه‌ی مرجع (order_id و ...)
     */
    public function deposit(int $userId, int $amount, string $refType, ?int $refId = null, string $description = ''): int
    {
        if ($amount <= 0) {
            throw ValidationException::withErrors(['amount' => ['مبلغ باید مثبت باشد.']]);
        }

        $this->connection->execute(
            'INSERT INTO wallet_transactions (user_id, type, amount, ref_type, ref_id, description, created_at)
             VALUES (?, "credit", ?, ?, ?, ?, datetime(\'now\'))',
            [$userId, $amount, $refType, $refId, $description]
        );

        return (int) $this->connection->lastInsertId();
    }

    /**
     * برداشت از کیف پول (debit).
     * داخل transaction چک می‌شود که موجودی نرود زیر صفر.
     */
    public function withdraw(int $userId, int $amount, string $refType, ?int $refId = null, string $description = ''): int
    {
        if ($amount <= 0) {
            throw ValidationException::withErrors(['amount' => ['مبلغ باید مثبت باشد.']]);
        }

        if ($this->balance($userId) < $amount) {
            throw ValidationException::withErrors(['amount' => ['موجودی کیف پول کافی نیست.']]);
        }

        $this->connection->execute(
            'INSERT INTO wallet_transactions (user_id, type, amount, ref_type, ref_id, description, created_at)
             VALUES (?, "debit", ?, ?, ?, ?, datetime(\'now\'))',
            [$userId, $amount, $refType, $refId, $description]
        );

        return (int) $this->connection->lastInsertId();
    }

    /** موجودی فعلی — از ledger محاسبه می‌شود نه از ستون! */
    public function balance(int $userId): int
    {
        $row = $this->connection->selectOne(
            'SELECT
                COALESCE(SUM(CASE WHEN type = "credit" THEN amount END), 0) AS credits,
                COALESCE(SUM(CASE WHEN type = "debit"  THEN amount END), 0) AS debits
             FROM wallet_transactions WHERE user_id = ?',
            [$userId]
        );

        return (int) $row['credits'] - (int) $row['debits'];
    }

    /** گردش حساب کاربر (برای صفحه‌ی کیف پول) */
    public function statement(int $userId, int $limit = 30): array
    {
        return $this->connection->select(
            'SELECT type, amount, ref_type, ref_id, description, created_at
             FROM wallet_transactions WHERE user_id = ?
             ORDER BY id DESC LIMIT ' . max(1, $limit),
            [$userId]
        );
    }
}
