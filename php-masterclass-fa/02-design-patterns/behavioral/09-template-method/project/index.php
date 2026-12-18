<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: فرایند ساخت گزارش (JSON/CSV/HTML) با مراحل یکسان و پیاده‌سازی متفاوت.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/SaleRow.php';
require_once __DIR__ . '/ReportGenerator.php';
require_once __DIR__ . '/JsonReportGenerator.php';
require_once __DIR__ . '/CsvReportGenerator.php';
require_once __DIR__ . '/HtmlReportGenerator.php';

/** ساخت گزارش با هر ژنراتور — داده‌ی ورودی یکسان */
function fill(ReportGenerator $generator): ReportGenerator
{
    $generator->addRow(new SaleRow('ماگ قهوه', 42, 7_560_000));
    $generator->addRow(new SaleRow('کتاب Clean Code', 17, 7_650_000));
    $generator->addRow(new SaleRow('کیبورد مکانیکی', 3, 8_700_000));

    return $generator;
}

echo '===== گزارش JSON =====', PHP_EOL;
echo fill(new JsonReportGenerator())->generate(), PHP_EOL, PHP_EOL;

echo '===== گزارش CSV =====', PHP_EOL;
echo fill(new CsvReportGenerator())->generate(), PHP_EOL;

echo '===== گزارش HTML =====', PHP_EOL;
echo fill(new HtmlReportGenerator())->generate(), PHP_EOL;
