<?php

declare(strict_types=1);

/**
 * انبار فایل — داده را داخل یک فایل JSON موقت نگه می‌دارد (واقعی‌ترین انبار این پروژه!)
 */
final class FileStorage implements StorageConnection
{
    private const string PATH = __DIR__ . '/storage.json';

    public function __construct(private readonly string $directory)
    {
    }

    public function save(string $key, string $value): string
    {
        $data = $this->readAll();
        $data[$key] = $value;
        file_put_contents(self::PATH, json_encode($data, JSON_UNESCAPED_UNICODE));

        return "File: کلید «{$key}» در فایل storage.json ذخیره شد";
    }

    public function load(string $key): string
    {
        return $this->readAll()[$key] ?? '(یافت نشد)';
    }

    public function describe(): string
    {
        return 'انبار فایلی در مسیر ' . $this->directory;
    }

    /** @return array<string, string> */
    private function readAll(): array
    {
        if (!is_file(self::PATH)) {
            return [];
        }

        /** @var array<string, string> */
        return json_decode((string) file_get_contents(self::PATH), true) ?: [];
    }
}
