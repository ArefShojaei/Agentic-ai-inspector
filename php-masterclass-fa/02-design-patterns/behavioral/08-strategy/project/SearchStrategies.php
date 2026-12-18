<?php

declare(strict_types=1);

/** قرارداد راهبردِ جستجو: الگوریتم قابل‌تعویض */
interface SearchStrategy
{
    /** @param Product[] $products @return Product[] */
    public function matches(Product $product): bool;

    public function label(): string;
}

/** جستجوی کلیدواژه‌ای در عنوان */
final class KeywordSearchStrategy implements SearchStrategy
{
    public function __construct(private readonly string $keyword)
    {
    }

    public function matches(Product $product): bool
    {
        return str_contains($product->title, $this->keyword);
    }

    public function label(): string
    {
        return "عنوان شامل «{$this->keyword}»";
    }
}

/** جستجوی بازه‌ی قیمتی */
final class PriceRangeSearchStrategy implements SearchStrategy
{
    public function __construct(
        private readonly int $min,
        private readonly int $max,
    ) {
    }

    public function matches(Product $product): bool
    {
        return $product->price >= $this->min && $product->price <= $this->max;
    }

    public function label(): string
    {
        return sprintf('قیمت بین %s و %s', number_format($this->min), number_format($this->max));
    }
}
