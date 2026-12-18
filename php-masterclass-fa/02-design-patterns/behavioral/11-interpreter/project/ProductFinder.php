<?php

declare(strict_types=1);

/**
 * جستجوگر محصول: عبارت جستجو را یک‌بار تجزیه می‌کند و بعد
 * همان درخت را روی تک‌تک محصولات تفسیر می‌کند (interpret).
 */
final class ProductFinder
{
    /** @param Product[] $products */
    public function __construct(private readonly array $products)
    {
    }

    /** پارس و فیلتر در یک قدم: رشته‌ی جستجو → محصولات منطبق */
    public function find(string $query): array
    {
        return $this->filter(QueryParser::parse($query));
    }

    /** فیلتر با عبارتِ از پیش تجزیه‌شده — بدون پارس مجدد برای هر محصول */
    public function filter(Expression $expression): array
    {
        return array_values(array_filter(
            $this->products,
            fn (Product $product): bool => $expression->interpret($product) === true,
        ));
    }
}
