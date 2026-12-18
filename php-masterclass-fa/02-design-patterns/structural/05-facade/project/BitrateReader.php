<?php

declare(strict_types=1);

require_once __DIR__ . '/Codec.php';
require_once __DIR__ . '/VideoFile.php';

/**
 * زیرسیستم ۱: خواننده‌ی نرخ بیت — فایل خام را می‌خواند و با کدک مقصد تبدیل می‌کند.
 * در دنیای واقعی این‌جا با ffmpeg کار می‌کنیم؛ اینجا با رشته شبیه‌سازی می‌کنیم.
 */
final class BitrateReader
{
    public static function read(VideoFile $file, Codec $codec): string
    {
        echo "  ┃ BitrateReader: خواندن «{$file->basename}.{$file->extension}» با کدک {$codec->value}", PHP_EOL;

        return sprintf('استریمِ خامِ %s', $file->basename);
    }

    public static function convert(string $buffer, Codec $target): string
    {
        echo "  ┃ BitrateReader: رمزگذاری مجدد با کدک {$target->label()}", PHP_EOL;

        return sprintf('%s → رمزگذاری‌شده به %s', $buffer, $target->value);
    }
}
