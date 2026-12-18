<?php

/**
 * فروشگاه (Commerce) — سمت کاتالوگ
 * --------------------------------------
 * Product + Inventory + Cart + Coupon
 *
 * نکته‌ی معماری:
 *   Cart به Session/Cookie وابسته نیست — یک CartId (کوکی یا دیتابیس) می‌گیرد؛
 *   پس هم مهمان می‌تواند سبد بریزد و بعد از لاگین ادغام شود.
 *
 * Inventory (موجودی):
 *   رزرو آتمیک — «موجود» و «رزروشده» دو عدد جدا هستند؛
 *   رزرو با UPDATE ... WHERE qty >= n اتمیک انجام می‌شود (بدون race condition)
 */

declare(strict_types=1);

namespace App\Commerce;

use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;

/**
 * سبد خرید (Shopping Cart)
 * cart_id: شناسه‌ی سبد (از کوکی برای مهمان، از user_id برای عضو)
 */
final class CartService
{
    public function __construct(
        private readonly Connection $connection,
        private readonly InventoryService $inventory,
    ) {
    }

    public function getOrCreate(string $cartId): array
    {
        return $this->items($cartId);
    }

    /** افزودن کالا — اول موجودی رزرو می‌شود، بعد به سبد اضافه می‌شود */
    public function add(string $cartId, int $productId, int $qty = 1): void
    {
        $qty = max(1, $qty);

        $this->inventory->reserve($productId, $qty);

        $existing = $this->connection->selectOne(
            'SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?',
            [$cartId, $productId]
        );

        if ($existing !== null) {
            $this->connection->execute(
                'UPDATE cart_items SET quantity = quantity + ? WHERE id = ?',
                [$qty, $existing['id']]
            );
            return;
        }

        $this->connection->execute(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)',
            [$cartId, $productId, $qty]
        );
    }

    /** تغییر تعداد — تفاوت رزرو/آزادسازی هوشمند */
    public function updateQuantity(string $cartId, int $productId, int $newQty): void
    {
        $item = $this->connection->selectOne(
            'SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?',
            [$cartId, $productId]
        );

        if ($item === null) {
            throw new NotFoundException('این کالا در سبد نیست.');
        }

        $diff = $newQty - (int) $item['quantity'];

        if ($diff > 0) {
            $this->inventory->reserve($productId, $diff);
        } elseif ($diff < 0) {
            $this->inventory->release($productId, -$diff);
        }

        $this->connection->execute(
            'UPDATE cart_items SET quantity = ? WHERE id = ?',
            [max(0, $newQty), $item['id']]
        );
    }

    /** حذف یک قلم — موجودیِ رزروشده آزاد می‌شود */
    public function remove(string $cartId, int $productId): void
    {
        $item = $this->connection->selectOne(
            'SELECT id, quantity FROM cart_items WHERE cart_id = ? AND product_id = ?',
            [$cartId, $productId]
        );

        if ($item !== null) {
            $this->inventory->release($productId, (int) $item['quantity']);
            $this->connection->execute('DELETE FROM cart_items WHERE id = ?', [$item['id']]);
        }
    }

    /** خالی‌کردن سبد (checkout یا discard) */
    public function clear(string $cartId): void
    {
        foreach ($this->items($cartId) as $item) {
            $this->inventory->release((int) $item['product_id'], (int) $item['quantity']);
        }
        $this->connection->execute('DELETE FROM cart_items WHERE cart_id = ?', [$cartId]);
    }

    /** آیتم‌های سبد با قیمت لحظه‌ای محصول */
    public function items(string $cartId): array
    {
        return $this->connection->select(
            'SELECT ci.product_id, ci.quantity, p.title, p.price
             FROM cart_items ci JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?',
            [$cartId]
        );
    }

    /** جمع سبد — مبنای محاسبه تخفیف و پرداخت */
    public function total(string $cartId): int
    {
        $row = $this->connection->selectOne(
            'SELECT SUM(ci.quantity * p.price) AS t
             FROM cart_items ci JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?',
            [$cartId]
        );
        return (int) ($row['t'] ?? 0);
    }

    /** انتقال سبد مهمان به سبد کاربر بعد از لاگین (merge) */
    public function merge(string $guestCartId, string $userCartId): void
    {
        foreach ($this->items($guestCartId) as $item) {
            $this->add($userCartId, (int) $item['product_id'], (int) $item['quantity']);
        }
        $this->connection->execute('DELETE FROM cart_items WHERE cart_id = ?', [$guestCartId]);
    }
}
