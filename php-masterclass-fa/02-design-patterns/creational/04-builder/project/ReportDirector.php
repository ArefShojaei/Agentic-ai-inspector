<?php

declare(strict_types=1);

require_once __DIR__ . '/QueryBuilder.php';

/**
 * Director (کارگردان): دستورالعمل‌های آماده‌ی پرتکرار را کپسوله می‌کند.
 * «گزارش برترین مشتریان» همیشه همین ترکیب گام‌هاست — پس یک بار اینجا نوشته می‌شود.
 */
final class ReportDirector
{
    /** ۱۰ مشتری برترِ یک شهر بر اساس مجموع خرید */
    public function topCustomers(string $city): SelectQuery
    {
        return (new QueryBuilder())
            ->select('id', 'full_name', 'total_spent')
            ->from('customers')
            ->where('city', '=', $city)
            ->where('status', '=', 'active')
            ->orderBy('total_spent', 'DESC')
            ->limit(10)
            ->build();
    }

    /** محصولات تازه‌ی یک دسته برای صفحه‌ی فید */
    public function latestProducts(string $category, int $count = 5): SelectQuery
    {
        return (new QueryBuilder())
            ->select('id', 'title', 'price')
            ->from('products')
            ->where('category', '=', $category)
            ->where('stock', '>', '0')
            ->orderBy('created_at', 'DESC')
            ->limit($count)
            ->build();
    }
}
