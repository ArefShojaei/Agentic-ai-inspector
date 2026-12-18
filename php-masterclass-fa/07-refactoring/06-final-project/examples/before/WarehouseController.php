<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بد» — کلاس چاق انبار کتاب (نسخه‌ی قبل از ریفکتورینگ)
// بوها:
//   Large Class + Divergent Change → دامنه + سرویس + کنسول، همه در یک کلاس
//   Long Method                    → addBook نزدیک به ۶۰ خط
//   Duplicate Code                 → بلوک اعتبارسنجی در addBook و sellBook تکرار شده
//   Switch Statements              → dispatch دستورها با switch
//   Primitive Obsession            → کتاب‌ها آرایه‌ی خامِ تو-در-تو
//   Magic Number                   → آستانه‌ی موجودی کم (۵) وسط کد
// ─────────────────────────────────────────────────────────────

final class WarehouseController
{
    /** انباره: کتاب‌ها به شکل آرایه‌ی خام */
    public array $books = [];

    public function handle(string $command, array $args = []): string
    {
        switch ($command) {
            case 'add':       return $this->addBook($args);
            case 'sell':      return $this->sellBook($args);
            case 'search':    return $this->searchBooks($args);
            case 'low-stock': return $this->lowStockReport();
            case 'stats':     return $this->inventoryStats();
            default:          return "دستور ناشناخته: {$command}";
        }
    }

    // متد بلند: اعتبارسنجی + ذخیره + قالب‌بندی پیام، همه با هم
    private function addBook(array $a): string
    {
        $title = $a['title'] ?? '';
        $isbn = $a['isbn'] ?? '';
        $price = $a['price'] ?? 0;
        $qty = $a['qty'] ?? 0;
        $cat = $a['category'] ?? 'عمومی';

        // بلوک اعتبارسنجی — همین منطق پایین‌تر در sellBook هم هست
        if (trim($title) === '') {
            return 'خطا: عنوان کتاب خالی است.';
        }
        if (trim($isbn) === '') {
            return 'خطا: شابک کتاب خالی است.';
        }
        if ($price <= 0) {
            return 'خطا: قیمت کتاب باید مثبت باشد.';
        }
        if ($qty <= 0) {
            return 'خطا: تعداد نسخه‌ها باید مثبت باشد.';
        }
        foreach ($this->books as $b) {
            if ($b['isbn'] === trim($isbn)) {
                return "خطا: کتابی با شابک {$isbn} قبلاً ثبت شده است.";
            }
        }

        // ذخیره‌ی خام — بدون هیچ شیء و کلاسِ دامنه
        $this->books[] = [
            'title' => trim($title),
            'isbn' => trim($isbn),
            'price' => (int) $price,
            'qty' => (int) $qty,
            'category' => $cat,
        ];

        // قالب‌بندی پیام کنسول وسطِ منطق دامنه
        return sprintf(
            'کتاب «%s» (%s) با قیمت %s تومان و %d نسخه اضافه شد.',
            trim($title),
            $cat,
            number_format((int) $price, 0, '.', '،'),
            (int) $qty
        );
    }

    private function sellBook(array $a): string
    {
        $isbn = $a['isbn'] ?? '';
        $qty = $a['qty'] ?? 0;

        // اعتبارسنجیِ تکراری (کپی از addBook)
        if (trim($isbn) === '') {
            return 'خطا: شابک کتاب خالی است.';
        }
        if ($qty <= 0) {
            return 'خطا: تعداد نسخه‌ها باید مثبت باشد.';
        }

        $found = null;
        foreach ($this->books as $b) {
            if ($b['isbn'] === trim($isbn)) {
                $found = $b;
                break;
            }
        }
        if ($found === null) {
            return "خطا: کتابی با شابک {$isbn} یافت نشد.";
        }
        if ($found['qty'] < $qty) {
            return sprintf('خطا: موجودی «%s» فقط %d نسخه است.', $found['title'], $found['qty']);
        }

        // تغییر وضعیت انبار، وسط کنترلر و با ارجاع
        $title = $found['title'];
        foreach ($this->books as &$b) {
            if ($b['isbn'] === trim($isbn)) {
                $b['qty'] -= $qty;
            }
        }
        unset($b);

        return sprintf('%d نسخه از «%s» فروخته شد.', $qty, $title);
    }

    private function searchBooks(array $a): string
    {
        $term = trim($a['term'] ?? '');
        if ($term === '') {
            return 'خطا: عبارت جستجو خالی است.';
        }
        $hits = [];
        foreach ($this->books as $b) {
            if (mb_stripos($b['title'], $term) !== false) {
                $hits[] = $b;
            }
        }
        if ($hits === []) {
            return "چیزی برای «{$term}» پیدا نشد.";
        }
        $lines = [];
        foreach ($hits as $h) {
            $lines[] = sprintf(
                '  - «%s» [%s] موجودی: %d نسخه — %s تومان',
                $h['title'],
                $h['category'],
                $h['qty'],
                number_format($h['price'], 0, '.', '،')
            );
        }

        return "نتایج جستجوی «{$term}» (" . count($hits) . " مورد):\n" . implode("\n", $lines);
    }

    private function lowStockReport(): string
    {
        $lines = [];
        foreach ($this->books as $b) {
            // عدد جادویی: آستانه‌ی موجودی کم
            if ($b['qty'] < 5) {
                $lines[] = sprintf('  - «%s»: فقط %d نسخه مانده', $b['title'], $b['qty']);
            }
        }
        if ($lines === []) {
            return 'همه‌چیز سرِجایش است؛ موجودی کم نداریم.';
        }

        return "گزارش موجودی کم (آستانه: ۵ نسخه):\n" . implode("\n", $lines);
    }

    private function inventoryStats(): string
    {
        $titles = count($this->books);
        $copies = 0;
        $value = 0;
        foreach ($this->books as $b) {
            $copies += $b['qty'];
            $value += $b['qty'] * $b['price'];
        }
        $avg = $titles > 0
            ? (int) round(array_sum(array_column($this->books, 'price')) / $titles)
            : 0;

        return sprintf(
            "آمار انبار:\n  عناوین: %d\n  کل نسخه‌ها: %d\n  ارزش انبار: %s تومان\n  میانگین قیمت: %s تومان",
            $titles,
            $copies,
            number_format($value, 0, '.', '،'),
            number_format($avg, 0, '.', '،')
        );
    }
}
