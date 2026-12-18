<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Adapter (هم‌ساز)
 * اجرا: php example/adapter.php
 */

/** هدف (Target): رابطی که کد مشتری انتظارش را دارد */
interface FileReader
{
    public function read(string $path): string;
}

/** سازگارشده (Adaptee): کلاس موجود با رابطِ متفاوت که نمی‌توانیم/نمی‌خواهیم تغییرش بدهیم */
final class JsonConfig
{
    /** این کلاس به جای path، «محتوا» می‌گیرد و آرایه برمی‌گرداند — با قراردادِ ما نمی‌خواند */
    public function parse(string $jsonContent): array
    {
        return json_decode($jsonContent, true, flags: JSON_THROW_ON_ERROR);
    }
}

/** هم‌ساز (Adapter): قراردادِ JsonConfig را به FileReader ترجمه می‌کند */
final class JsonFileAdapter implements FileReader
{
    public function __construct(private readonly JsonConfig $adaptee)
    {
    }

    public function read(string $path): string
    {
        // ترجمه‌ی دقیق همان کاری که مشتری لازم دارد: فایل بخوان، محتوایش را بده
        $content = (string) file_get_contents($path);
        $parsed = $this->adaptee->parse($content);

        // خروجیِ مورد انتظار مشتری: رشته
        return (string) ($parsed['value'] ?? '');
    }
}

// ---- کد مشتری: فقط با FileReader کار می‌کند و از JsonConfig بی‌خبر است ----
$file = tempnam(sys_get_temp_dir(), 'demo') . '.json';
file_put_contents($file, '{"value": "سلام از دنیای JSON"}');

$reader = new JsonFileAdapter(new JsonConfig());
echo $reader->read($file), PHP_EOL;

unlink($file);
