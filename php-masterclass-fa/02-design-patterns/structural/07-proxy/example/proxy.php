<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Proxy (جانشین) — نوعِ کنترل دسترسی
 * مشتری به جای شیء اصلی، با جانشین کار می‌کند و جانشین تصمیم می‌گیرد.
 * اجرا: php example/proxy.php
 */

interface Document
{
    public function open(): string;
}

/** شیء اصلی: گزارش محرمانه — بازکردنش یعنی دسترسی کامل */
final class ConfidentialReport implements Document
{
    public function __construct(private readonly string $content)
    {
    }

    public function open(): string
    {
        return "📄 محتوای گزارش: {$this->content}";
    }
}

/** جانشینِ محافظ: همان اینترفیس، ولی اول نقشِ کاربر را می‌سنجد */
final class DocumentProxy implements Document
{
    public function __construct(
        private readonly Document $inner,
        private readonly string $userRole,
    ) {
    }

    public function open(): string
    {
        if ($this->userRole !== 'manager') {
            return "⛔ جانشین: نقشِ «{$this->userRole}» اجازه‌ی بازکردن گزارش محرمانه را ندارد";
        }

        return $this->inner->open(); // مجاز بود؛ درِ واقعی باز شد
    }
}

$report = new ConfidentialReport('حقوقِ تیم فنی — فروردین');

// ---- مشتری همیشه «یک Document» می‌بیند؛ تفاوت فقط در نقش است ----
$manager = new DocumentProxy($report, 'manager');
$intern = new DocumentProxy($report, 'intern');

echo $manager->open(), PHP_EOL;
echo $intern->open(), PHP_EOL;
echo '✔ مشتری مستقیم به گزارش نزد؛ جانشینِ نگهبان تصمیم گرفت — شیء اصلی از رد شدن حتی باخبر نشد.', PHP_EOL;
