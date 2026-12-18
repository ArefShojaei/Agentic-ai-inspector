<?php

declare(strict_types=1);

/**
 * پروژه‌ی مبحث الگوریتم‌های رشته:
 * ۱) بررسی سرقت ادبی ساده‌ی دو متن فارسی با KMP
 * ۲) شمارش تکرار الگو (و مقایسه با substr_count داخلی PHP)
 * ۳) بنچمارک واقعیِ Naive در برابر KMP و Rabin-Karp روی متن بزرگِ بدترین حالت
 */

require_once __DIR__ . '/../src/string_algorithms.php';

function bench_ms(callable $fn): float
{
    $start = hrtime(true);
    $fn();
    return (hrtime(true) - $start) / 1e6;
}

function check(bool $condition, string $label): void
{
    if (!$condition) {
        fwrite(STDERR, "خطای راستی‌آزمایی: {$label}" . PHP_EOL);
        exit(1);
    }
    echo "  ✓ {$label}" . PHP_EOL;
}

echo "╔══════════════════════════════════════════════════════════════╗" . PHP_EOL;
echo "║   مبحث ۱۰ — رشته‌ها: سرقت ادبی، شمارش الگو، بنچمارک KMP    ║" . PHP_EOL;
echo "╚══════════════════════════════════════════════════════════════╝" . PHP_EOL . PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۱】 راستی‌آزمایی درستی الگوریتم‌ها" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
check(kmp_lps('ababd') === [0, 0, 1, 2, 0], 'جدول LPS برای «ababd» = [0,0,1,2,0]');
check(kmp_lps('aaaa') === [0, 1, 2, 3], 'جدول LPS برای «aaaa» = [0,1,2,3] (پیشوندِ تکرارشونده)');

// هر سه الگوریتم باید دقیقاً یک پاسخ بدهند — شامل حالت‌های هم‌پوشان و فارسی
$cases = [
    ['ababab', 'abab'],           // رخداد هم‌پوشان
    ['aaaa', 'aa'],                // هم‌پوشان کلاسیک
    ['سلام بر شما', 'شما'],        // فارسی
    ['به برنامه‌نویسی خوش آمدید', 'نامه'], // زیررشته‌ی وسطِ کلمه (بایت به بایت درست است)
    ['abc', 'abcd'],               // الگو بلندتر از متن
    ['abc', 'x'],                  // غایب
];
foreach ($cases as [$text, $pat]) {
    $n = naive_search($text, $pat);
    $k = kmp_search($text, $pat);
    $r = rabin_karp_search($text, $pat);
    check($n === $k && $k === $r, sprintf('سه الگوریتم یکسان: «%s» در «%s» → %s', $pat, $text, json_encode($k)));
}
check(naive_search('ababab', 'abab') === [0, 2], 'رخدادهای هم‌پوشان «abab» در «ababab» = اندیس 0 و 2');
check(kmp_search('', 'a') === [] && naive_search('a', '') === [], 'الگوی تهی یا متن تهی → نتیجه‌ی تهی');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۲】 بررسی سرقت ادبی: چه چیزی از متن اصلی در متن مشکوک کپی شده؟" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$original = [
    'برنامه‌نویسی مهارت حل مسئله است.',
    'الگوریتم‌ها قلب برنامه‌نویسی هستند.',
    'انتخاب ساختار داده‌ی درست نیمی از مسیر است.',
    'پیچیدگی زمانی رفتار کد را پیش‌بینی می‌کند.',
    'حافظه‌ی مصرفی هم به اندازه‌ی زمان اهمیت دارد.',
    'تمرین مستمر مهارت را تثبیت می‌کند.',
    'خواندن کد دیگران راه یادگیری است.',
    'ساده‌نویسی نشانه‌ی تسلط است.',
    'تست‌نویسی از باگ جلوگیری می‌کند.',
    'بازبینی کد کیفیت را بالا می‌برد.',
];
$suspect = 'در این مقاله نگاهی می‌اندازیم به اصول کدنویسی. الگوریتم‌ها قلب برنامه‌نویسی هستند. '
    . 'هر توسعه‌دهنده باید اصول را بیاموزد. پیچیدگی زمانی رفتار کد را پیش‌بینی می‌کند. '
    . 'این جمله‌ها برای نمونه ساخته شده‌اند. خواندن کد دیگران راه یادگیری است. '
    . 'نویسنده بحث را جمع‌بندی می‌کند. تست‌نویسی از باگ جلوگیری می‌کند.';

$matched = [];
foreach ($original as $i => $sentence) {
    $hits = kmp_search($suspect, $sentence);
    if ($hits !== []) {
        $matched[] = $i;
        echo sprintf("  ✓ جمله‌ی %d عیناً کپی شده: «%s» (در بایت %d متن مشکوک)", $i + 1, $sentence, $hits[0]) . PHP_EOL;
    }
}
check($matched === [1, 3, 6, 8], 'دقیقاً جمله‌های ۲، ۴، ۷ و ۹ کپی شده‌اند (اندیس صفر-مبنا: 1,3,6,8)');
$percent = count($matched) / count($original) * 100;
echo sprintf("  درصد تشابه نزدیک به سرقت: %d از %d جمله = %.0f%%", count($matched), count($original), $percent) . PHP_EOL;
check((int) $percent === 40, 'درصد کپی‌شدگی = ۴۰٪');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۳】 شمارش تکرار الگو با KMP (و مقایسه با substr_count داخلی PHP)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$originalText = implode(' ', $original);
foreach ([['برنامه‌نویسی', $originalText], ['برنامه‌نویسی', $suspect], ['است', $originalText]] as [$needle, $haystack]) {
    $mine = count(kmp_search($haystack, $needle));
    $builtin = substr_count($haystack, $needle);
    check($mine === $builtin, sprintf('شمارش «%s»: KMP = %d == substr_count = %d', $needle, $mine, $builtin));
}
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۴】 ماناکر: بلندترین زیررشته‌ی متقارن (پالیندروم)" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
$palindrome = manacher_longest_palindrome('شهر شوش قدیمی است و ابوتراب هم رفت');
check(trim($palindrome) === 'شوش', sprintf('بلندترین متقارنِ فارسی: «%s»', trim($palindrome)));
echo sprintf("  در «شهر شوش قدیمی است و ابوتراب هم رفت» → «%s»", $palindrome) . PHP_EOL;
echo "  (نکته: فاصله‌های دو طرف «شوش» هم خودشان متقارن‌اند؛ خروجی « شوش » شامل دو فاصله است)" . PHP_EOL;
check(manacher_longest_palindrome('abba') === 'abba', 'ماناکر: تقارن زوج «abba»');
check(manacher_longest_palindrome('abcba') === 'abcba', 'ماناکر: تقارن فرد «abcba»');
$noPal = manacher_longest_palindrome('کتاب‌ها');
check(mb_strlen($noPal) === 1, 'بدون متقارنِ بلندتر از ۱ حرف، خودِ حرف برگردانده می‌شود');
echo PHP_EOL;

// ─────────────────────────────────────────────────────────────
echo "【۵】 بنچمارک بدترین حالت: Naive در برابر KMP و Rabin-Karp" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
// متن ۲۰۰ کیلوبایتیِ «اب اب اب...» و الگویی که تقریباً همه‌جا منطبق می‌شود اما هرگز کامل نمی‌شود
$bigText = str_repeat('اب', 50_000);            // 200,000 بایت
$trapPattern = str_repeat('اب', 60) . 'ج';      // ۱۲۱ حرف: ۱۲۰ بایت می‌بَرد و آخرش می‌شکند
echo sprintf("  متن: %s بایت (۵۰ هزار تکرار «اب») — الگو: %d بایت", number_format(strlen($bigText)), strlen($trapPattern)) . PHP_EOL;
echo sprintf("  حافظه‌ی متن در RAM: %.2f مگابایت", strlen($bigText) / 1024 / 1024) . PHP_EOL;

$tNaive = bench_ms(fn () => $r1 = naive_search($bigText, $trapPattern));
$tKmp = bench_ms(fn () => $r2 = kmp_search($bigText, $trapPattern));
$tRk = bench_ms(fn () => $r3 = rabin_karp_search($bigText, $trapPattern));

$r1 = naive_search($bigText, $trapPattern);
$r2 = kmp_search($bigText, $trapPattern);
$r3 = rabin_karp_search($bigText, $trapPattern);
check($r1 === $r2 && $r2 === $r3 && $r2 === [], 'هر سه الگوریتم یکسان: الگو هیچ‌جا کامل پیدا نشد');

echo "  الگوریتم      |   زمان (ms)  | پیچیدگی" . PHP_EOL;
echo str_repeat('─', 62) . PHP_EOL;
echo sprintf("  %-13s | %12.1f | O(n × m)", 'ساده (Naive)', $tNaive) . PHP_EOL;
echo sprintf("  %-13s | %12.1f | O(n + m)", 'KMP', $tKmp) . PHP_EOL;
echo sprintf("  %-13s | %12.1f | O(n + m) میانگین", 'رابین-کارپ', $tRk) . PHP_EOL;
check($tKmp < $tNaive, 'KMP روی بدترین حالت از Naive سریع‌تر است (همیشه باید چنین باشد)');
echo sprintf("  برتری KMP بر Naive در این تست: %.0f برابر", $tNaive / max($tKmp, 1e-9)) . PHP_EOL;
echo PHP_EOL;
echo "نتیجه: برای جستجوی یک الگوی تکی، تابع داخلی strpos (که خودش از خانواده‌ی" . PHP_EOL;
echo "Boyer-Moore/Horspool بهره می‌برد) کافی است؛ اما وقتی چند الگو، رخدادهای" . PHP_EOL;
echo "هم‌پوشان یا هشِ پنجره‌های متوالی لازم است، همین الگوریتم‌ها زیرِ دست‌تان‌اند." . PHP_EOL;
