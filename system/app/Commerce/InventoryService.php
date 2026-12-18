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

/** موجودی با رزرو آتمیک — قلب فروشگاه بدون overshoot */
final class InventoryService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    /**
     * رزرو تعداد از موجودی.
     * یک UPDATE اتمیک: اگر موجودی کافی نبود، هیچ ردیفی تغییر نمی‌کند.
     * این الگو جلوی «فروش ۱۰۰ عدد از ۳ تای موجود» را در concurrency می‌گیرد.
     */
    public function reserve(int $productId, int $qty): void
    {
        $affected = $this->connection->execute(
            'UPDATE inventory SET reserved = reserved + ?
             WHERE product_id = ? AND quantity - reserved >= CAST(? AS INTEGER)',
            [$qty, $productId, $qty]
        );

        if ($affected === 0) {
            throw ValidationException::withErrors([
                'stock' => ["موجودی کافی نیست برای محصول #{$productId}."],
            ]);
        }
    }

    /** آزادکردن رزرو (سبد حذف شد / پرداخت شکست خورد) */
    public function release(int $productId, int $qty): void
    {
        $this->connection->execute(
            'UPDATE inventory SET reserved = MAX(0, reserved - ?) WHERE product_id = ?',
            [$qty, $productId]
        );
    }

    /** کاهش قطعی موجودی بعد از پرداخت موفق (committed) */
    public function commit(int $productId, int $qty): void
    {
        $affected = $this->connection->execute(
            'UPDATE inventory
             SET quantity = MAX(0, quantity - ?), reserved = MAX(0, reserved - ?)
             WHERE product_id = ?',
            [$qty, $qty, $productId]
        );

        if ($affected === 0) {
            throw new NotFoundException("Inventory for product [{$productId}] not found.");
        }
    }

    public function available(int $productId): int
    {
        $row = $this->connection->selectOne(
            'SELECT COALESCE(quantity, 0) - COALESCE(reserved, 0) AS a FROM inventory WHERE product_id = ?',
            [$productId]
        );
        return (int) ($row['a'] ?? 0);
    }
}
