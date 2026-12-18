<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: قالب سند (Invoice) با الگوی Prototype
 * یک قالب استاندارد می‌سازیم و برای هر مشتری با clone + شخصی‌سازی، نسخه‌ی مستقل می‌دهیم.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/InvoiceLine.php';
require_once __DIR__ . '/InvoiceTemplate.php';
require_once __DIR__ . '/InvoiceRegistry.php';

// ---- ۱) ساخت پرهزینه‌ی قالب‌ها: فقط دو بار در کل اجرا ----
$standard = InvoiceTemplate::createDefault();

$vip = InvoiceTemplate::createDefault();
$vip->globalDiscountPercent = 20;   // قالب VIP: تخفیف دائمی ۲۰٪
$vip->paymentTerms = 'پرداخت اقساطی در ۴ فوریت — بدون کارمزد';

$registry = new InvoiceRegistry();
$registry->register('استاندارد', $standard);
$registry->register('ویژه', $vip);

echo 'هزینه‌ی ساخت قالب‌ها (فقط ۲ بار): ', InvoiceTemplate::$constructionCost, PHP_EOL, PHP_EOL;

// ---- ۲) صدور صورت‌حساب با کپی از قالب — بدون ساخت از صفر ----
echo "══════ صورت‌حساب ۱: مشتری عادی (قالب استاندارد) ══════", PHP_EOL;
$invoice1 = $registry->get('استاندارد');
$invoice1->lines[] = new InvoiceLine('ارسال با پست پیشتاز', 1, 45_000);
echo $invoice1->render(), PHP_EOL, PHP_EOL;

echo "══════ صورت‌حساب ۲: مشتری ویژه (قالب ویژه + شخصی‌سازی) ══════", PHP_EOL;
$invoice2 = $registry->get('ویژه');
$invoice2->brandColor = '#D4AF37';   // رنگ طلایی فقط برای همین نسخه
$invoice2->lines[] = new InvoiceLine('مشاوره اختصاصی', 2, 500_000);
echo $invoice2->render(), PHP_EOL, PHP_EOL;

// ---- ۳) اثبات استقلال کپی‌ها ----
echo "══════ اثبات استقلال کپی‌ها ══════", PHP_EOL;
echo 'قالب استاندارد همچنان ', count($standard->lines), ' خط دارد (صورت‌حساب ۱ دومی را اضافه کرد: ',
    count($invoice1->lines), ' خط)', PHP_EOL;
echo 'قالب ویژه رنگ اصلی خودش را دارد: ', $vip->brandColor, ' (نسخه‌ی کلون: ', $invoice2->brandColor, ')', PHP_EOL;
echo 'هزینه‌ی ساخت پس از ۲ صدور (باید همان بماند): ', InvoiceTemplate::$constructionCost, PHP_EOL;
