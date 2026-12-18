<?php

declare(strict_types=1);

require_once __DIR__ . '/Bird.php';
require_once __DIR__ . '/FlyingBird.php';
require_once __DIR__ . '/Sparrow.php';
require_once __DIR__ . '/Penguin.php';

echo "=== دموی «بعد»: قراردادها صادق شدند ===" . PHP_EOL . PHP_EOL;

/** مراقب پرندگان با هر Bird کار می‌کند — بدون ریسک */
function feed(Bird $bird): void
{
    echo 'غذا: ' . $bird->eat() . PHP_EOL;
}

/** نمایش پرواز فقط با FlyingBird کار می‌کند — تضمین از نوع، نه از try/catch */
function flightShow(FlyingBird $bird): void
    {
    echo 'پرواز: ' . $bird->fly() . PHP_EOL;
}

feed(new Sparrow('گنجشکِ حیاط'));
feed(new Penguin('پنگوئنِ باغ‌وحش'));

echo PHP_EOL;
flightShow(new Sparrow('گنجشکِ پشت‌بام'));

// اگر پنگوئن را به flightShow بدهیم؟ TypeError در همان مرز — قبل از ورود به منطق
echo PHP_EOL . '--- تلاش برای پروازِ پنگوئن (تست مرز) ---' . PHP_EOL;
try {
    flightShow(new Penguin('پنگوئنِ باغ‌وحش'));
} catch (TypeError $e) {
    echo '✔ خطای نوع در مرز رد شد: کامپایلر/ران‌تایمِ PHP خودش قرارداد را پاس می‌دارد' . PHP_EOL;
}

echo PHP_EOL;
echo 'نتیجه: پنگوئن جایش در سلسله‌مراتب دارد، اما در جای «پرنده‌ی پرنده‌باز» نیست.' . PHP_EOL;
echo 'هیچ کدی هم نیست که با Bird کار کند و ناگهان بشکند.' . PHP_EOL;
