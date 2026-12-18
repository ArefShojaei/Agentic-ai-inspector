<?php

declare(strict_types=1);

/**
 * انبار Redis — اتصال شبکه را شبیه‌سازی می‌کنیم و یک کش ساده‌ی درون‌حافظه‌ای داریم
 */
final class RedisConnection implements StorageConnection
{
    /** @var array<string, string> کش شبیه‌سازی‌شده */
    private array $cache = [];

    public function __construct(
        private readonly string $host,
        private readonly int $port,
    ) {
    }

    public function save(string $key, string $value): string
    {
        $ttl = 3600; // ثانیه — شبیه SET key value EX 3600

        $this->cache[$key] = $value;

        return "Redis: کلید «{$key}» با TTL {$ttl} ثانیه ست شد";
    }

    public function load(string $key): string
    {
        return $this->cache[$key] ?? '(نداریم)';
    }

    public function describe(): string
    {
        return "اتصال Redis به {$this->host}:{$this->port}";
    }
}
