<?php

declare(strict_types=1);

require_once __DIR__ . '/VideoFile.php';

/**
 * زیرسیستم ۲: میکسر صدا — ناهماهنگی صدا و تصویر فایل مبدأ را اصلاح می‌کند.
 */
final class AudioMixer
{
    public function fix(VideoFile $file): string
    {
        echo "  ┃ AudioMixer: جداسازی و اصلاح شیفتِ صوتیِ «{$file->basename}»", PHP_EOL;

        return sprintf('صدای اصلاح‌شده‌ی %s', $file->basename);
    }
}
