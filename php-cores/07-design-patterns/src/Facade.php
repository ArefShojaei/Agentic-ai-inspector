<?php

declare(strict_types=1);

namespace Cores\Patterns\Structural;

/**
 * الگوی Facade — پراکسی استاتیک روی یک service.
 *
 * این همان مکانیزم واقعی Illuminate\Support\Facades\Facade است:
 *     Cache::remember(...)  →  static __callStatic →  cache->remember(...)
 *
 * نکتهٔ مهم: Facade «شیء را در جیب استاتیک نگه می‌دارد»؛
 * تست‌پذیری با Mockery::mock + swap برمی‌گردد (در README ببین).
 */
class Facade
{
    /** @var array<class-string<Facade>, object> نمونهٔ در دسترس استاتیک */
    protected static array $resolvedInstances = [];

    /** کلاسِ سرویسِ پشت این فساد — هر فرزند باید بدهد */
    protected static function serviceClass(): string
    {
        throw new \LogicException('فرزند Facade باید serviceClass را override کند');
    }

    public static function swap(object $instance): void
    {
        static::$resolvedInstances[static::class] = $instance;
    }

    protected static function instance(): object
    {
        return static::$resolvedInstances[static::class] ??= new (static::serviceClass())();
    }

    /**
     * هر فراخوانی استاتیک را به نمونهٔ سرویس عبور می‌دهد.
     * @param array<int,mixed> $arguments
     */
    public static function __callStatic(string $method, array $arguments): mixed
    {
        return static::instance()->{$method}(...$arguments);
    }
}

/** سرویس واقعی پشت فساد */
final class Cart
{
    /** @var array<string,int> */
    public array $items = [];

    public function add(string $sku, int $qty = 1): int
    {
        $this->items[$sku] = ($this->items[$sku] ?? 0) + $qty;

        return $this->items[$sku];
    }

    public function totalQuantity(): int
    {
        return array_sum($this->items);
    }
}

/** فساد Cart — کاربر با CartFacade::add() کار می‌کند نه با new Cart() */
final class CartFacade extends Facade
{
    protected static function serviceClass(): string
    {
        return Cart::class;
    }
}
