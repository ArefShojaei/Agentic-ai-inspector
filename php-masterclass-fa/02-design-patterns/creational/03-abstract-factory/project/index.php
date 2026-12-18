<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: کیت رابط کاربری با دو تم تاریک/روشن
 * یک صفحه‌ی «پروفایل کاربر» را با هر دو کارخانه رندر می‌کنیم.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/UiKitFactory.php';
require_once __DIR__ . '/DarkUiKitFactory.php';
require_once __DIR__ . '/LightUiKitFactory.php';

/**
 * کد مشتری: کل صفحه را با «یک» کارخانه می‌سازد.
 * به هیچ کلاس Dark/Light اشاره‌ای نیست — این تابع برای تم سوم هم بدون تغییر کار می‌کند.
 */
function renderProfilePage(UiKitFactory $kit): string
{
    $lines = [
        'صفحه: پروفایل کاربر',
        $kit->createButton('ذخیره تغییرات')->render(),
        $kit->createButton('انصراف')->render(),
        $kit->createAlert('رمز عبور شما به‌روزرسانی شد', 'success')->render(),
        $kit->createAlert('ایمیل تایید نشده است', 'error')->render(),
        $kit->createCard('اشتراک ویژه', 'اعضای ویژه از ارسال رایگان و ۲۴ ماه پشتیبانی بهره‌مند می‌شوند.')->render(),
    ];

    return implode(PHP_EOL, $lines);
}

$kits = [
    new DarkUiKitFactory(),
    new LightUiKitFactory(),
];

foreach ($kits as $kit) {
    echo "══════════ رندر با تم: {$kit->themeName()} ══════════", PHP_EOL;
    echo renderProfilePage($kit), PHP_EOL, PHP_EOL;
}

echo '✔ renderProfilePage فقط UiKitFactory را می‌شناسد؛ تم جدید یعنی یک کارخانه‌ی مشخصِ دیگر، بدون دست‌زدن به کد صفحه.', PHP_EOL;
