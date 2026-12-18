<?php

declare(strict_types=1);

/**
 * پراکسی ۱ — بارگذاری تنبل (Lazy Loading / Virtual Proxy)
 * تصویرِ سنگین فقط وقتی ساخته می‌شود که واقعاً render شود.
 */

interface Image
{
    public function render(): string;
}

/** شیء اصلی: تصویر ۱٫۵ مگابایتی که ساختش (بارگذاری از دیسک) هزینه دارد */
final class HeavyImage implements Image
{
    public static int $loads = 0;

    private string $pixels;

    public function __construct(private readonly string $name)
    {
        // شبیه‌سازیِ بارگذاریِ سنگین: تخصیصِ داده‌ی پیکسل
        $this->pixels = str_repeat('▓', 512 * 1_024);
        self::$loads++;
    }

    public function render(): string
    {
        $kb = (int) (strlen($this->pixels) / 1_024);

        return "🖼 «{$this->name}» رندر شد (داده‌ی پیکسل: {$kb} کیلوبایت)";
    }
}

/** جانشین تنبل: ساختش آنی است؛ تصویر واقعی در اولین render ساخته می‌شود */
final class LazyImageProxy implements Image
{
    private ?Image $real = null;

    public function __construct(private readonly string $name)
    {
    }

    public function render(): string
    {
        // 🔑 اولین نیاز، اولین بارگذاری — نه قبل از آن
        $this->real ??= new HeavyImage($this->name);

        return $this->real->render();
    }

    public function isLoaded(): bool
    {
        return $this->real !== null;
    }
}
