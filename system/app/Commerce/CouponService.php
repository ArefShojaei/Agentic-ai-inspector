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
 * کد تخفیف (Coupon System) + موتور ساده‌ی تخفیف
 *
 * انواع کد:
 *   percent → 20% تخفیف (max_discount سقفش را محدود می‌کند)
 *   fixed   → مبلغ ثابت
 *   min_amount → حداقل مبلغ سبد برای فعال شدن
 */
final class CouponService
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function create(string $code, string $type, int $value, ?int $maxDiscount = null, int $minAmount = 0, int $usageLimit = 100): array
    {
        if (!in_array($type, ['percent', 'fixed'], true)) {
            throw ValidationException::withErrors(['type' => ['نوع تخفیف باید percent یا fixed باشد.']]);
        }

        $this->connection->execute(
            'INSERT INTO coupons (code, type, value, max_discount, min_amount, usage_limit, used_count, created_at)
             VALUES (?, ?, ?, ?, ?, ?, 0, datetime(\'now\'))',
            [strtoupper($code), $type, $value, $maxDiscount, $minAmount, $usageLimit]
        );

        return $this->findByCode($code);
    }

    /** اعمال کد روی مبلغ — خروجی: مبلغ نهایی + جزئیات تخفیف */
    public function apply(string $code, int $amount): array
    {
        $coupon = $this->findByCode($code);

        if ($coupon === []) {
            throw ValidationException::withErrors(['coupon' => ['کد تخفیف یافت نشد.']]);
        }

        if ((int) $coupon['usage_limit'] > 0 && (int) $coupon['used_count'] >= (int) $coupon['usage_limit']) {
            throw ValidationException::withErrors(['coupon' => ['ظرفیت این کد تکمیل شده است.']]);
        }

        if ($amount < (int) $coupon['min_amount']) {
            throw ValidationException::withErrors(['coupon' => [sprintf('حداقل مبلغ سبد برای این کد %d است.', (int) $coupon['min_amount'])]]);
        }

        $discount = match ($coupon['type']) {
            'percent' => (int) floor($amount * ((int) $coupon['value'] / 100)),
            'fixed' => (int) $coupon['value'],
            default => 0,
        };

        // سقف تخفیف (مهم برای کدهای درصدی روی سبد‌های بزرگ)
        if ($coupon['max_discount'] !== null) {
            $discount = min($discount, (int) $coupon['max_discount']);
        }

        $discount = min($discount, $amount); // تخفیف بیشتر از مبلغ سبد نمی‌شود

        return [
            'coupon' => $coupon['code'],
            'original_amount' => $amount,
            'discount' => $discount,
            'final_amount' => $amount - $discount,
        ];
    }

    /** مصرف کد بعد از خرید موفق */
    public function markUsed(string $code): void
    {
        $this->connection->execute(
            'UPDATE coupons SET used_count = used_count + 1 WHERE code = ?',
            [strtoupper($code)]
        );
    }

    public function findByCode(string $code): array
    {
        return $this->connection->selectOne('SELECT * FROM coupons WHERE code = ?', [strtoupper($code)]) ?? [];
    }
}
