<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: تبدیل ویدئو با زیرسیستم چندکلاسی و یک فاسادِ تک‌متد.
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/VideoConverter.php';

echo '══════ ۱) مشتری با فاساد — کل کارِ مشتری فقط این دو خط است ══════', PHP_EOL;
$converter = new VideoConverter();
$output = $converter->convert('funny.ogg', 'mp4');
echo 'خروجی برای مشتری: ', $output, PHP_EOL;

echo PHP_EOL, '══════ ۲) استفاده‌ی مکرر — فاساد state ندارد، هر تبدیل مستقل است ══════', PHP_EOL;
$output2 = $converter->convert('holiday.webm', 'ogg');
echo 'خروجی برای مشتری: ', $output2, PHP_EOL;

echo PHP_EOL, '══════ ۳) همان کار «بدون فاساد» — مشتری خودش ارکسترتر می‌شود ══════', PHP_EOL;
// ❌ هر مصرف‌کننده باید ترتیبِ مراحل و جزئیاتِ هر ۵ کلاس را بلد باشد:
require_once __DIR__ . '/VideoFile.php';
require_once __DIR__ . '/BitrateReader.php';
require_once __DIR__ . '/AudioMixer.php';
require_once __DIR__ . '/Muxer.php';

$file = new VideoFile('funny.ogg');                                    // ۱. خودش فایل را بسازد
$source = $file->sourceCodec;                                           // ۲. کدک مبدأ را در بیاورد
$target = Codec::fromExtension('mp4');                                  // ۳. کدک مقصد را در بیاورد
$rawBuffer = BitrateReader::read($file, $source);                        // ۴. بخواند
$converted = BitrateReader::convert($rawBuffer, $target);               // ۵. تبدیل کند
$audio = (new AudioMixer())->fix($file);                                // ۶. صدا را جدا اصلاح کند
$output3 = (new Muxer())->mux($file, $converted, $audio, $target);            // ۷. خودش ترکیب کند
echo 'خروجی: ', $output3, ' (همان نتیجه — ولی مشتی کدِ آگاه از همه‌چیز)', PHP_EOL;

echo PHP_EOL, '── مقایسه ──', PHP_EOL;
echo '• با فاساد: مشتری فقط «فایل و فرمت مقصد» را می‌داند؛ یک متد، یک نتیجه.', PHP_EOL;
echo '• بدون فاساد: مشتری باید ترتیب ۷ مرحله، وابستگی‌های ۵ کلاس زیرسیستم و', PHP_EOL;
echo '  این‌که AudioMixer باید روی «فایل مبدأ» اجرا شود نه خروجیِ تبدیل‌شده را بداند.', PHP_EOL;
echo '✔ اگر فردا زیرسیستم یک مرحله‌ی جدید بگیرد (مثلاً وصله‌ی زیرنویس)، فقط فاساد ویرایش می‌شود؛', PHP_EOL;
echo '  همه‌ی مشتری‌های بدونِفاسادِ این چرخه باید تک‌تک پیدا و اصلاح شوند.', PHP_EOL;
