<?php

declare(strict_types=1);

/**
 * پراکسی ۲ — کش (Smart / Caching Proxy)
 * سرویس آب‌وهوای شبیه‌سازی‌شده با تأخیرِ ۳۰۰ میلی‌ثانیه‌ای و پراکسیِ کش‌کننده.
 */

interface WeatherService
{
    public function forecast(string $city): string;
}

/** سرویس «واقعی»: هر فراخوانی کند است و باید شمرودش کنیم */
final class SlowWeatherService implements WeatherService
{
    public int $calls = 0;

    public function forecast(string $city): string
    {
        $this->calls++;
        usleep(300_000); // ۳۰۰ میلی‌ثانیه تأخیر مصنوعی — مثل سرویس خارجی

        // پیش‌بینیِ قطعی (بدون تصادفی‌بودن) بر اساس نام شهر
        $condition = match (crc32($city) % 3) {
            0 => 'آفتابی ☀',
            1 => 'ابری ☁',
            default => 'بارانی 🌧',
        };
        $temp = 12 + (crc32($city) % 15);

        return "{$city}: {$condition}، {$temp} درجه";
    }
}

/** جانشینِ کش‌کننده: پاسخ‌های تازه را نگه می‌دارد؛ در محدوده‌ی TTL دوباره سرویس را نمی‌زند */
final class CachedWeatherProxy implements WeatherService
{
    /** @var array<string, array{value: string, at: float}> */
    private array $cache = [];

    public function __construct(
        private readonly WeatherService $inner,
        private readonly float $ttlSeconds = 5.0,
    ) {
    }

    public function forecast(string $city): string
    {
        $key = mb_strtolower(trim($city));
        $now = microtime(true);

        // ✅ کشِ تازه؟ هیچ تماسی با سرویس واقعی نمی‌گیریم
        if (isset($this->cache[$key]) && ($now - $this->cache[$key]['at']) < $this->ttlSeconds) {
            return '[از کش] ' . $this->cache[$key]['value'];
        }

        $value = $this->inner->forecast($city);
        $this->cache[$key] = ['value' => $value, 'at' => $now];

        return $value;
    }
}
