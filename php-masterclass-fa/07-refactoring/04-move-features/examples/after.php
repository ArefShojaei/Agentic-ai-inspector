<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «بعد»: هر دلیلِ تغییر، یک کلاس
// درمان‌ها:
//   Extract Class   → HtmlReportFormatter (قالب‌بندی) و Mailer (ارسال)
//   Move Field      → تنظیمات smtp رفت سراغ Mailer
//   Move Method     → netProfit رفت داخل SalesReport (درمان Feature Envy)
//   Hide Delegate   → Store::bookTitleByIsbn به‌جای زنجیره‌ی پیام
// ─────────────────────────────────────────────────────────────

/** فقط داده‌ی فروش + محاسباتِ خودش — دیگر HTML و ایمیل اینجا کار ندارند */
final class SalesReport
{
    public function __construct(
        private readonly array $sales,
        private readonly array $expenses,
    ) {
    }

    /** Move Method: محاسبه‌ی سود آمد خانه‌ی داده‌اش */
    public function netProfit(): float
    {
        return array_sum($this->sales) - array_sum($this->expenses);
    }

    /** @return array<string, int> */
    public function sales(): array
    {
        return $this->sales;
    }
}

/** Extract Class: مسئولیتِ «چطور نمایش بدهیم» جدا شد */
final class HtmlReportFormatter
{
    public function render(SalesReport $report): string
    {
        $profit = $report->netProfit();
        $rows = '';
        foreach ($report->sales() as $month => $amount) {
            $rows .= sprintf('<tr><td>%s</td><td>%s</td></tr>', $month, number_format($amount, 0, '.', '،'));
        }

        return sprintf('<table>%s</table><p>سود خالص: %s تومان</p>', $rows, number_format($profit, 0, '.', '،'));
    }
}

/** Extract Class + Move Field: تنظیمات SMTP حالا مالِ خودِ فرستنده است */
final class Mailer
{
    public function __construct(
        private readonly string $host,
        private readonly int $port,
    ) {
    }

    public function sendReportTo(string $to): string
    {
        // شبیه‌سازی ارسال ایمیل
        return sprintf('ایمیل گزارش به %s از طریق %s:%d ارسال شد.', $to, $this->host, $this->port);
    }
}

final class BookRecord
{
    public function __construct(public readonly string $title)
    {
    }
}

final class Inventory
{
    /** @param array<string, BookRecord> $books کلید = شابک */
    public function __construct(private readonly array $books)
    {
    }

    public function findByIsbn(string $isbn): BookRecord
    {
        return $this->books[$isbn] ?? throw new RuntimeException("شابک {$isbn} یافت نشد.");
    }
}

final class Store
{
    public function __construct(private readonly Inventory $inventory)
    {
    }

    /** Hide Delegate: مصرف‌کننده فقط «چیزی که می‌خواهد» را می‌پرسد */
    public function bookTitleByIsbn(string $isbn): string
    {
        return $this->inventory->findByIsbn($isbn)->title;
    }
}

// ─── اجرای برنامه: همان سناریو، ساختارِ تک‌مسئولیتیته ───
$report = new SalesReport(
    ['فروردین' => 320000, 'اردیبهشت' => 280000, 'خرداد' => 410000],
    ['فروردین' => 180000, 'اردیبهشت' => 190000, 'خرداد' => 210000],
);

echo 'سود خالص: ' . number_format($report->netProfit(), 0, '.', '،') . " تومان\n";

$formatter = new HtmlReportFormatter();
echo 'HTML: ' . $formatter->render($report) . "\n";

$mailer = new Mailer('mail.example.com', 587);
echo $mailer->sendReportTo('manager@example.com') . "\n";

$store = new Store(new Inventory([
    '978-600-119-112-9' => new BookRecord('مردی به نام او'),
    '978-600-119-113-6' => new BookRecord('خوکداری و پرورش آن'),
]));

echo 'عنوان: ' . $store->bookTitleByIsbn('978-600-119-112-9') . "\n";
