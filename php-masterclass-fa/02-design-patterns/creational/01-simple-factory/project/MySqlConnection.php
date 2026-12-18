<?php

declare(strict_types=1);

/**
 * انبار MySQL — اتصال واقعی ندارد؛ اتصال را شبیه‌سازی می‌کنیم (چون در محیط آموزشی سرور نداریم)
 */
final class MySqlConnection implements StorageConnection
{
    /** @var array<string, string> حافظه‌ی شبیه‌سازی‌شده‌ی ردیف‌ها */
    private array $rows = [];

    public function __construct(
        private readonly string $host,
        private readonly string $database,
        private readonly string $username,
    ) {
    }

    public function save(string $key, string $value): string
    {
        $this->rows[$key] = $value;

        return "MySQL: ردیف «{$key}» در دیتابیس «{$this->database}» ذخیره شد";
    }

    public function load(string $key): string
    {
        return $this->rows[$key] ?? '(خالی)';
    }

    public function describe(): string
    {
        return 'اتصال MySQL به ' . $this->host . '/' . $this->database;
    }
}
