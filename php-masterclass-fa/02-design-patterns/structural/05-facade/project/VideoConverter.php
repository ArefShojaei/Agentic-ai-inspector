<?php

declare(strict_types=1);

require_once __DIR__ . '/Codec.php';
require_once __DIR__ . '/VideoFile.php';
require_once __DIR__ . '/BitrateReader.php';
require_once __DIR__ . '/AudioMixer.php';
require_once __DIR__ . '/Muxer.php';

/**
 * فاساد (نما): تنها درِ ورودی به زیرسیستمِ تبدیل ویدئو.
 * مشتری فقط convert() را صدا می‌زند؛ ترتیب و جزئیاتِ پنج زیرسیستم اینجاست و فقط اینجا.
 */
final class VideoConverter
{
    /**
     * کل چرخه‌ی تبدیل در یک متد:
     * خواندن با کدک مبدأ ← رمزگذاری با کدک مقصد ← اصلاح صدا ← ترکیب
     */
    public function convert(string $filename, string $targetFormat): string
    {
        echo "  🎬 فاساد VideoConverter: تبدیل «{$filename}» به «{$targetFormat}» آغاز شد", PHP_EOL;

        $file = new VideoFile($filename);
        $source = $file->sourceCodec;
        $target = Codec::fromExtension($targetFormat);

        $rawBuffer = BitrateReader::read($file, $source);
        $converted = BitrateReader::convert($rawBuffer, $target);
        $audio = (new AudioMixer())->fix($file);
        $output = (new Muxer())->mux($file, $converted, $audio, $target);

        echo "  🎬 فاساد VideoConverter: «{$filename}» آماده شد", PHP_EOL;

        return $output;
    }
}
