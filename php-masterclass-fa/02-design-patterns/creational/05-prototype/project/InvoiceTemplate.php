<?php

declare(strict_types=1);

require_once __DIR__ . '/InvoiceLine.php';

/**
 * قالب سند (Invoice Template) — نقش Prototype.
 * «ساختنِ این قالب از صفر» پرهزینه است: از تنظیمات برند، لوگو، شرایط پرداخت و ...
 * پس یک بار می‌سازیمش و بعد با clone کپی و شخصی‌سازی می‌کنیم.
 */
final class InvoiceTemplate
{
    /** @param array<int, InvoiceLine> $lines */
    public function __construct(
        public string $brandName,
        public string $brandColor,
        public string $paymentTerms,
        public array $lines = [],
        public int $globalDiscountPercent = 0,
    ) {
    }

    /** شمارش هزینه‌ی ساخت: در پروژه واقعی این فراخوانی‌های سنگین، اینجا فقط شمرده می‌شوند */
    public static int $constructionCost = 0;

    public static function createDefault(): self
    {
        // شبیه‌سازی ساخت پرهزینه: هر بار که قالب از صفر ساخته شود، شمارنده بالا می‌رود
        self::$constructionCost += 100;

        return new self(
            brandName: 'فروشگاه زاگرس',
            brandColor: '#2563EB',
            paymentTerms: 'پرداخت تا ۷ روز کاری — واریز به شماره کارت ۶۰۳۷-****',
            lines: [
                new InvoiceLine('حق اشتراک ماهانه', 1, 290_000),
                new InvoiceLine('پشتیبانی اختصاصی', 1, 150_000),
            ],
            globalDiscountPercent: 0,
        );
    }

    /**
     * متد جادویی __clone: با هر clone خودکار صدا زده می‌شود.
     * آرایه‌ی خطوط را کپی عمیق می‌کنیم (هر عنصر هم clone) تا اشیاء مشترک نمانند.
     */
    public function __clone()
    {
        $this->lines = array_map(
            static fn (InvoiceLine $line): InvoiceLine => clone $line,
            $this->lines,
        );
    }

    /** جمع کل با اعمال تخفیف سراسری */
    public function total(): int
    {
        $sum = 0;

        foreach ($this->lines as $line) {
            $sum += $line->total();
        }

        return (int) round($sum * (1 - $this->globalDiscountPercent / 100));
    }

    /** پیش‌نمایش متنی سند */
    public function render(): string
    {
        $rows = [];

        foreach ($this->lines as $line) {
            $rows[] = sprintf(
                '  %-28s ×%d = %s ریال',
                $line->description,
                $line->quantity,
                number_format($line->total()),
            );
        }

        return implode(PHP_EOL, [
            "── {$this->brandName} (رنگ: {$this->brandColor}) ──",
            ...$rows,
            "شرایط پرداخت: {$this->paymentTerms}",
            sprintf('جمع قابل پرداخت: %s ریال', number_format($this->total())),
        ]);
    }
}
