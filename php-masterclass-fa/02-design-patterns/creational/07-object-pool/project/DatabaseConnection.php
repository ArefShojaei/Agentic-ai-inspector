<?php

declare(strict_types=1);

/**
 * اتصال شبیه‌سازی‌شده‌ی دیتابیس — «گران‌ساخت» است: هر نمونه‌ی تازه، یک واحد هزینه دارد
 */
final class DatabaseConnection
{
    public readonly string $id;

    public int $queriesServed = 0;

    public function __construct()
    {
        // ساختِ واقعی: TCP handshake + auth + select schema — اینجا فقط شناسه + هزینه‌ی زمانی شبیه‌سازی می‌شود
        usleep(2000); // ~۲ میلی‌ثانیه تاخیر ساخت
        $this->id = 'conn-' . str_pad((string) random_int(1, 999), 3, '0', STR_PAD_LEFT);
    }

    public function query(string $sql): string
    {
        ++$this->queriesServed;

        return sprintf('[%s] %s', $this->id, $sql);
    }

    /** پیش از بازگشت به استخر، وضعیت موقتی پاک می‌شود — شیء «مثل نو» می‌شود */
    public function reset(): void
    {
        // تراکنش باز و متغیرهای session ای باید ریست شوند؛ ما فقط شمارنده را نگه می‌داریم
    }
}
