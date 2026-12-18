<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: درخت کامنت‌ها + دو بازدیدکننده (اکسپورت و اسپم‌چک).
 * یک ساختار ثابت، عملیات‌های نو — بدون تغییر کلاس Comment.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/CommentVisitor.php';
require_once __DIR__ . '/Comment.php';
require_once __DIR__ . '/TextExportVisitor.php';
require_once __DIR__ . '/SpamCheckVisitor.php';
require_once __DIR__ . '/CountVisitor.php';

// ساخت درخت کامنت (پست وبلاگی با پاسخ‌ها)
$root = (new Comment('نویسنده', 'نظرتان درباره‌ی مقاله‌ی الگوهای طراحی چیست؟'))
    ->addReply(new Comment('سارا', 'الگوی Strategy را عاشقم!'))
    ->addReply(new Comment('بازاریاب ناشناس', 'درآمد میلیونی بدون کار! کلیک کنید'))
    ->addReply(
        (new Comment('علی', 'سوالم درباره‌ی Visitor است'))
            ->addReply(new Comment('نویسنده', 'بزودی مقاله‌ی جداگانه‌اش را می‌نویسم'))
            ->addReply(new Comment('لینک‌فروش', 'برای تخفیف ویژه به http://spam.example بروید'))
    );

// ---------- بازدید ۱: اکسپورت متنی ----------
echo '=== خروجی اکسپورت (TextExportVisitor) ===', PHP_EOL;
$exporter = new TextExportVisitor();
$root->accept($exporter);
echo $exporter->result(), PHP_EOL;

// ---------- بازدید ۲: اسپم‌چک ----------
echo '=== گزارش اسپم (SpamCheckVisitor) ===', PHP_EOL;
$checker = new SpamCheckVisitor();
$root->accept($checker);
echo $checker->report(), PHP_EOL, PHP_EOL;

// ---------- نکته: عملیات سوم در یک کلاسِ کوچکِ جدا، باز هم بدون تغییر Comment ----------
echo '=== شمارش کل کامنت‌ها (CountVisitor کوچک) ===', PHP_EOL;

$counter = new CountVisitor();
$root->accept($counter);
echo 'تعداد کل کامنت‌ها در درخت: ', $counter->count, PHP_EOL;
