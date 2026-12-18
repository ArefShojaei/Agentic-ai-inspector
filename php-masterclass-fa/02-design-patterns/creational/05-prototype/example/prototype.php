<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Prototype (نمونه‌ی اولیه)
 * نکته‌ی کلیدی: clone در PHP کپیِ «سطحی» است — برای اشیاء تودرتو باید __clone را بازنویسی کنیم.
 * اجرا: php example/prototype.php
 */

/** شیء تودرتو: آدرس مشتری */
final class Address
{
    public function __construct(public string $city)
    {
    }
}

/** نمونه‌ی اولیه: کارت ویزیت که کپی می‌شود */
final class BusinessCard
{
    public function __construct(
        public string $owner,
        public Address $address,
    ) {
    }

    /**
     * متد جادویی __clone: بعد از clone خودکار صدا زده می‌شود.
     * اینجا آدرس را هم کپی می‌کنیم تا دو کارت، دو آدرسِ مستقل داشته باشند.
     */
    public function __clone()
    {
        $this->address = clone $this->address;
    }
}

// ---- ساختِ پرهزینه فقط یک بار ----
$template = new BusinessCard('شرکت مادر', new Address('تهران'));

// ---- کپی ارزان، بدون دوباره‌ساختن از صفر ----
$card1 = clone $template;
$card1->owner = 'شعبه‌ی شیراز';
$card1->address->city = 'شیراز';   // اگر __clone نبود، آدرسِ قالب هم خراب می‌شد!

$card2 = clone $template;
$card2->owner = 'شعبه‌ی تبریز';
$card2->address->city = 'تبریز';

echo 'قالب    : ', $template->owner, ' — ', $template->address->city, PHP_EOL;
echo 'کپی ۱   : ', $card1->owner, ' — ', $card1->address->city, PHP_EOL;
echo 'کپی ۲   : ', $card2->owner, ' — ', $card2->address->city, PHP_EOL;
echo $template === $card1 ? 'یکسان' : 'مستقل', PHP_EOL;
