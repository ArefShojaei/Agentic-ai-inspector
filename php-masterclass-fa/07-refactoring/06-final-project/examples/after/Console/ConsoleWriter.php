<?php

declare(strict_types=1);

namespace BookWarehouse\Console;

use BookWarehouse\Domain\Book;
use BookWarehouse\Service\WarehouseStats;

/** مسئولیتِ تنها: قالب‌بندی پیام‌های کنسول */
final class ConsoleWriter
{
    public function bookAdded(Book $book): string
    {
        return sprintf(
            'کتاب «%s» (%s) با قیمت %s تومان و %d نسخه اضافه شد.',
            $book->title,
            $book->category,
            $this->money($book->price),
            $book->copies()
        );
    }

    public function bookSold(Book $book, int $copies): string
    {
        return sprintf('%d نسخه از «%s» فروخته شد.', $copies, $book->title);
    }

    /** @param list<Book> $hits */
    public function searchResults(string $term, array $hits): string
    {
        if ($hits === []) {
            return "چیزی برای «{$term}» پیدا نشد.";
        }
        $lines = [];
        foreach ($hits as $book) {
            $lines[] = sprintf(
                '  - «%s» [%s] موجودی: %d نسخه — %s تومان',
                $book->title,
                $book->category,
                $book->copies(),
                $this->money($book->price)
            );
        }

        return "نتایج جستجوی «{$term}» (" . count($hits) . " مورد):\n" . implode("\n", $lines);
    }

    /** @param list<Book> $books */
    public function lowStockReport(array $books): string
    {
        if ($books === []) {
            return 'همه‌چیز سرِجایش است؛ موجودی کم نداریم.';
        }
        $lines = [];
        foreach ($books as $book) {
            $lines[] = sprintf('  - «%s»: فقط %d نسخه مانده', $book->title, $book->copies());
        }

        return "گزارش موجودی کم (آستانه: ۵ نسخه):\n" . implode("\n", $lines);
    }

    public function statsReport(WarehouseStats $stats): string
    {
        return sprintf(
            "آمار انبار:\n  عناوین: %d\n  کل نسخه‌ها: %d\n  ارزش انبار: %s تومان\n  میانگین قیمت: %s تومان",
            $stats->titles,
            $stats->copies,
            $this->money($stats->totalValue),
            $this->money($stats->averagePrice)
        );
    }

    private function money(int $value): string
    {
        return number_format($value, 0, '.', '،');
    }
}
