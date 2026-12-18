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
 * مدیریت سفارش
 */
final class OrderService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly CartService $cart,
        private readonly InventoryService $inventory,
        private readonly CouponService $coupons,
        private readonly EventDispatcher $events,
    ) {
    }

    /**
     * ساخت سفارش از روی سبد خرید.
     * آیتم‌ها با قیمت لحظه‌ای snapshot می‌شوند — «Order Snapshot».
     */
    public function createFromCart(string $cartId, int $userId, ?string $couponCode = null): array
    {
        $items = $this->cart->items($cartId);
        if ($items === []) {
            throw ValidationException::withErrors(['cart' => ['سبد خرید خالی است.']]);
        }

        $subtotal = $this->cart->total($cartId);

        // اعمال تخفیف (اگر کد داده شده)
        $discount = 0;
        if ($couponCode !== null) {
            $result = $this->coupons->apply($couponCode, $subtotal);
            $discount = (int) $result['discount'];
        }

        $total = $subtotal - $discount;

        // آیا سفارش قبل از این، رزرو موجودی را داشته؟ بله — cart.add رزرو کرده.
        $this->connection->execute(
            'INSERT INTO orders (user_id, subtotal, discount, total, status, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))',
            [$userId, $subtotal, $discount, $total, OrderStatus::PENDING]
        );

        $orderId = $this->connection->lastInsertId();

        foreach ($items as $item) {
            $this->connection->execute(
                'INSERT INTO order_items (order_id, product_id, title, quantity, unit_price)
                 VALUES (?, ?, ?, ?, ?)',
                [$orderId, $item['product_id'], $item['title'], $item['quantity'], $item['price']]
            );
        }

        $this->events->dispatch(new GenericEvent('order.created', [
            'order_id' => $orderId,
            'user_id' => $userId,
            'total' => $total,
        ]));

        return $this->find($orderId);
    }

    /** تغییر وضعیت سفارش (پرداخت شد / ارسال شد / ...) */
    public function updateStatus(int $orderId, string $status): array
    {
        $order = $this->findOrFail($orderId);
        $from = (string) $order['status'];

        if ($from === OrderStatus::CANCELLED) {
            throw ValidationException::withErrors(['status' => ['سفارش لغو‌شده قابل تغییر نیست.']]);
        }

        $this->connection->execute(
            'UPDATE orders SET status = ?, updated_at = datetime(\'now\') WHERE id = ?',
            [$status, $orderId]
        );

        // اگر لغو شد: رزرو موجودی آزاد شود (قبلاً cart رزرو کرده بود)
        if ($status === OrderStatus::CANCELLED) {
            foreach ($this->items($orderId) as $item) {
                $this->inventory->release((int) $item['product_id'], (int) $item['quantity']);
            }
        }

        $this->events->dispatch(new GenericEvent('order.status_changed', [
            'order_id' => $orderId,
            'from' => $from,
            'to' => $status,
            'user_id' => (int) $order['user_id'],
        ]));

        return $this->find($orderId);
    }

    public function find(int $orderId): array
    {
        return $this->connection->selectOne(
            'SELECT * FROM orders WHERE id = ?',
            [$orderId]
        ) ?? [];
    }

    public function findOrFail(int $orderId): array
    {
        $order = $this->find($orderId);
        if ($order === []) {
            throw new NotFoundException("Order [{$orderId}] not found.");
        }
        return $order;
    }

    public function items(int $orderId): array
    {
        return $this->connection->select(
            'SELECT * FROM order_items WHERE order_id = ?',
            [$orderId]
        );
    }

    public function forUser(int $userId): array
    {
        return $this->connection->select(
            'SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC',
            [$userId]
        );
    }
}
