<?php

declare(strict_types=1);

// ─────────────────────────────────────────────────────────────
// کد «قبل»: کلاس Report — یک کلاس، سه دلیلِ تغییر (Divergent Change)
//   ۱) قالب‌بندی HTML (وقتی طراحی سایت عوض شود تغییر می‌کند)
//   ۲) ارسال ایمیل  (وقتی SMTP عوض شود تغییر می‌کند)
//   ۳) داده‌ی فروش  (وقتی مدل مالی تغییر کند)
// + فیلد smtp که اصلاً به «گزارش» ربط ندارد (به Mailer تعلق دارد)
// ─────────────────────────────────────────────────────────────

final class Report
{
    /** بوی: این فیلد جایش اینجا نیست — Move Field */
    private array $smtp = ['host' => 'mail.example.com', 'port' => 587];

    public function __construct(
        private readonly array $sales,
        private readonly array $expenses,
    ) {
    }

    // بوی: getter های خام — همه دنیا به داده‌ی داخلی دسترسی دارد
    public function getSales(): array
    {
        return $this->sales;
    }

    public function getExpenses(): array
    {
        return $this->expenses;
    }

    public function toHtml(): string
    {
        $totalSales = array_sum($this->sales);
        $profit = $totalSales - array_sum($this->expenses);
        $rows = '';
        foreach ($this->sales as $month => $amount) {
            $rows .= sprintf('<tr><td>%s</td><td>%s</td></tr>', $month, number_format($amount, 0, '.', '،'));
        }

        return sprintf('<table>%s</table><p>سود خالص: %s تومان</p>', $rows, number_format($profit, 0, '.', '،'));
    }

    public function sendByEmail(string $to): string
    {
        // شبیه‌سازی ارسال ایمیل
        return sprintf(
            'ایمیل گزارش به %s از طریق %s:%d ارسال شد.',
            $to,
            $this->smtp['host'],
            $this->smtp['port']
        );
    }
}

// بوی: Feature Envy — این تابع با داده‌های Report بیشتر کار می‌کند تا با خودش
function netProfitOf(Report $report): float
{
    return array_sum($report->getSales()) - array_sum($report->getExpenses());
}

// ─── سناریوی دوم: زنجیره‌ی پیام (Message Chain) ───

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

    // بوی: مصرف‌کننده برای یک عنوان کتاب باید کل ساختار داخلی را بداند
    public function getInventory(): Inventory
    {
        return $this->inventory;
    }
}

// ─── اجرای برنامه ───
$report = new Report(
    ['فروردین' => 320000, 'اردیبهشت' => 280000, 'خرداد' => 410000],
    ['فروردین' => 180000, 'اردیبهشت' => 190000, 'خرداد' => 210000],
);

echo 'سود خالص: ' . number_format(netProfitOf($report), 0, '.', '،') . " تومان\n";
echo 'HTML: ' . $report->toHtml() . "\n";
echo $report->sendByEmail('manager@example.com') . "\n";

$store = new Store(new Inventory([
    '978-600-119-112-9' => new BookRecord('مردی به نام او'),
    '978-600-119-113-6' => new BookRecord('خوکداری و پرورش آن'),
]));

// زنجیره‌ی پیام: قانون دمیترو نقض شده — سه نقطه، دو دانشِ داخلی
echo 'عنوان: ' . $store->getInventory()->findByIsbn('978-600-119-112-9')->title . "\n";
