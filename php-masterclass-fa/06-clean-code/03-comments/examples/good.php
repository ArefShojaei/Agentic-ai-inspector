<?php

declare(strict_types=1);

// ✅ کد تمیز: همان محاسبه‌ی هزینه‌ی ارسال bad.php، بدون هیچ کامنت بد.
// فقط دو جا کامنت مانده — هر دو «چرا» را می‌گویند، جایی که کد به‌تنهایی نمی‌تواند.

// ✅ ثابت‌ها جای کامنتِ «4500 یعنی چه» — اسم و مقدار، خودشان را توضیح می‌دهند
final class ShippingRates
{
    public const RATE_PER_KM = 4_500;            // تومان به‌ازای هر کیلومتر
    public const EXPEDITED_SURCHARGE = 0.2;      // نرخ عجله: ۲۰٪
    public const HEAVY_PACKAGE_THRESHOLD = 5;    // کیلوگرم
}

final class WeightBracket
{
    public static function all(): array
    {
        return [
            [0, 1, 8_000],      // سبک
            [1, 5, 15_000],     // معمولی
            [5, PHP_INT_MAX, 30_000], // سنگین
        ];
    }

    public static function baseCostFor(int $weightKg): int
    {
        foreach (self::all() as [$minKg, $maxKg, $baseCost]) {
            if ($weightKg >= $minKg && $weightKg < $maxKg) {
                return $baseCost;
            }
        }
        return 15_000; // غیرممکن است، اما PHP نیاز به مسیر خروج دارد
    }
}

// ✅ امضای تابع + اسم‌های گویا، جای همه‌ی کامنت‌های «w وزن است» را گرفته‌اند
function calculateShippingCost(int $weightKg, int $distanceKm, bool $isExpedited): int
{
    $baseCost = WeightBracket::baseCostFor($weightKg);
    $distanceCost = $distanceKm * ShippingRates::RATE_PER_KM;
    $totalCost = $baseCost + $distanceCost;

    if ($isExpedited) {
        $totalCost = (int) round($totalCost * (1 + ShippingRates::EXPEDITED_SURCHARGE));
    }
    return $totalCost;
}

// ✅ این کامنت «چرا» می‌گوید نه «چی»: محدودیتی که از کد برنمی‌آید
function calculateTotalWeight(array $packages): int
{
    $totalWeightKg = 0;
    foreach ($packages as $package) {
        // وزن پکیج‌های چین به گرم است، نه کیلوگرم؛ تبدیل از ۱۴۰۲ اجباری شده است
        $totalWeightKg += $package['countryOfOrigin'] === 'CN'
            ? (int) round($package['weightG'] / 1000)
            : $package['weightKg'];
    }
    return $totalWeightKg;
}

echo "محاسبه‌ی هزینه‌ی ارسال (نسخه‌ی بدون کامنت‌های مزخرف):" . PHP_EOL;
echo str_repeat('=', 48) . PHP_EOL;

$ordinaryShipment = calculateShippingCost(weightKg: 6, distanceKm: 120, isExpedited: false);
printf("مرسوله‌ی عادی ۶ کیلویی، ۱۲۰ کیلومتر: %s تومان%s", number_format($ordinaryShipment), PHP_EOL);

$lightShipment = calculateShippingCost(weightKg: 1, distanceKm: 40, isExpedited: true);
printf("مرسوله‌ی سبک ۱ کیلویی، ۴۰ کیلومتر، عجله‌دار: %s تومان%s", number_format($lightShipment), PHP_EOL);

// ✅ نمونه‌ی docblock مفید: قرارداد ورودی/خروجی را برای IDE و PHPStan ثبت می‌کند

/**
 * جمع وزن پکیج‌ها با واحد یکدست (کیلوگرم).
 *
 * @param array<int, array{weightKg: int, weightG?: int, countryOfOrigin: string}> $packages
 * @return int وزن کل به کیلوگرم
 */
$totalWeight = calculateTotalWeight([
    ['weightKg' => 2, 'countryOfOrigin' => 'IR'],
    ['weightG' => 1500, 'countryOfOrigin' => 'CN'],
]);
printf("وزن کل دو پکیج (ایرانی + چینی): %d کیلوگرم%s", $totalWeight, PHP_EOL);
