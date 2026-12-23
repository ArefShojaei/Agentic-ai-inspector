<?php

declare(strict_types=1);

namespace Cores\Patterns\Structural;

/**
 * الگوی Decorator — رفتار جدید دور همان interface.
 *
 * همان چیزی که لاراول روی Cache/Session/Log می‌سازد:
 * خواندن از دیتابیس → لایهٔ کش → لایهٔ لاگ؛ همه یک قرارداد.
 */
interface ProductRepository
{
    /** @return array<int, array<string,mixed>> */
    public function all(): array;
}

final class InMemoryProductRepository implements ProductRepository
{
    private array $products = [
        ['sku' => 'kb-01', 'name' => 'کیبورد مکانیکی', 'price' => 1_950_000],
        ['sku' => 'ms-02', 'name' => 'ماوس گیمینگ',    'price' => 890_000],
    ];

    public function all(): array
    {
        // در دنیای واقعی: DB::table('products')->get()
        return $this->products;
    }
}

/**
 * Decorator اول: کش درون‌حافظه با TTL ساده
 */
final class CachedProductRepository implements ProductRepository
{
    /** @var array<string, array{value: array, at: float}> */
    private array $cache = [];

    private float $hits = 0;

    public function __construct(
        private readonly ProductRepository $inner,      // چیزِ تزئیت‌شده
        private readonly float $ttlSeconds = 0.5,
    ) {
    }

    public function all(): array
    {
        $key  = 'products:all';
        $now  = microtime(true);
        $slot = $this->cache[$key] ?? null;

        if ($slot !== null && ($now - $slot['at']) < $this->ttlSeconds) {
            $this->hits++;
            return $slot['value'];                    // پاسخ از کش — بدون inner
        }

        $value = $this->inner->all();                 // واقعاً برو زیرساخت
        $this->cache[$key] = ['value' => $value, 'at' => $now];

        return $value;
    }

    public function hits(): int
    {
        return (int) $this->hits;
    }
}
