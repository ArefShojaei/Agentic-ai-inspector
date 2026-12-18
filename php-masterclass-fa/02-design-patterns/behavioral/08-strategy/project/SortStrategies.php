<?php

declare(strict_types=1);

/** قرارداد راهبردِ مرتب‌سازی: الگوریتم قابل‌تعویض */
interface SortStrategy
{
    /** @param Product[] $products @return Product[] */
    public function sort(array $products): array;

    public function label(): string;
}

/** مرتب‌سازی بر اساس قیمت — صعودی یا نزولی با یک فلگ */
final class PriceSortStrategy implements SortStrategy
{
    public function __construct(private readonly bool $descending = false)
    {
    }

    public function sort(array $products): array
    {
        usort($products, fn (Product $a, Product $b) =>
            $a->price <=> $b->price);

        return $this->descending ? array_reverse($products) : $products;
    }

    public function label(): string
    {
        return $this->descending ? 'قیمت (نزولی)' : 'قیمت (صعودی)';
    }
}

/** مرتب‌سازی بر اساس امتیاز کاربران (نزولی) */
final class RatingSortStrategy implements SortStrategy
{
    public function sort(array $products): array
    {
        usort($products, fn (Product $a, Product $b) =>
            $b->rating <=> $a->rating); // بالاترین امتیاز اول

        return $products;
    }

    public function label(): string
    {
        return 'امتیاز کاربران';
    }
}

/** مرتب‌سازی بر اساس جدیدترین */
final class NewestSortStrategy implements SortStrategy
{
    public function sort(array $products): array
    {
        usort($products, fn (Product $a, Product $b) =>
            $a->ageDays <=> $b->ageDays); // کمترین سن = جدیدترین

        return $products;
    }

    public function label(): string
    {
        return 'جدیدترین';
    }
}
