<?php

declare(strict_types=1);

/**
 * کاتالوگ محصول — مصرف‌کننده‌ی راهبردها.
 * خودش هیچ الگوریتم مرتب‌سازی نمی‌داند؛ کار را به راهبردِ جاری می‌سپارد
 * و راهبرد در زمان اجرا قابل تعویض است.
 */
final class ProductCatalog
{
    private SortStrategy $sortStrategy;

    /** @param Product[] $products */
    public function __construct(
        private readonly array $products,
        SortStrategy $sortStrategy = new PriceSortStrategy(),
    ) {
        $this->sortStrategy = $sortStrategy;
    }

    /** تعویض الگوریتم مرتب‌سازی در زمان اجرا — بدون ساخت دوباره‌ی کاتالوگ */
    public function setSortStrategy(SortStrategy $strategy): void
    {
        $this->sortStrategy = $strategy;
    }

    /** جستجو با راهبرد داده‌شده + مرتب‌سازی با راهبرد جاری */
    public function list(SearchStrategy $search): array
    {
        $found = array_filter($this->products, fn (Product $p) => $search->matches($p));

        return $this->sortStrategy->sort(array_values($found));
    }
}
