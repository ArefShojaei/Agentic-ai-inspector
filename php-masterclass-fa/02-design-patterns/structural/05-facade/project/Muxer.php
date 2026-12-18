<?php

declare(strict_types=1);

require_once __DIR__ . '/Codec.php';
require_once __DIR__ . '/VideoFile.php';

/**
 * زیرسیستم ۳: مالتی‌پلکسر — استریم ویدئو و صدا را در یک ظرفِ خروجی ترکیب می‌کند.
 */
final class Muxer
{
    public function mux(VideoFile $file, string $videoBuffer, string $audioBuffer, Codec $target): string
    {
        echo "  ┃ Muxer: ترکیب ویدئو و صدا در ظرف {$target->value}", PHP_EOL;

        return sprintf('%s.%s', $file->basename, $target->value);
    }
}
