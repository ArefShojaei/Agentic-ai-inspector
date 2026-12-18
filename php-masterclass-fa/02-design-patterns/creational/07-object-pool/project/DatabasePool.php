<?php

declare(strict_types=1);

require_once __DIR__ . '/DatabaseConnection.php';

/**
 * استخر اتصال‌ها (Connection Pool)
 * سیاست: تا سقف max اتصال تازه می‌سازد؛ بعد از آن فقط بازیافت؛
 * اگر مشتریِ بیش از max هم‌زمان بخواهد، در صف انتظار می‌ماند (waitQueue).
 */
final class DatabasePool
{
    /** @var array<int, DatabaseConnection> */
    private array $free = [];

    /** @var array<int, DatabaseConnection> */
    private array $inUse = [];

    /** @var array<int, string> مشتری‌هایی که منتظر اتصال‌اند */
    private array $waitQueue = [];

    public function __construct(private readonly int $max = 3)
    {
    }

    /** گرفتن اتصال؛ اگر همه شلوغ بود، مشتری وارد صف می‌شود */
    public function acquire(string $client): DatabaseConnection
    {
        if ($this->free === [] && count($this->inUse) >= $this->max) {
            $this->waitQueue[] = $client;

            throw new RuntimeException("{$client}: همه‌ی {$this->max} اتصال شلوغ است؛ در صف انتظار قرار گرفتم");
        }

        // اولویت با بازیافت؛ ساختِ تازه فقط وقتی هیچ آزادی نیست و زیر سقفیم
        $connection = array_pop($this->free) ?? new DatabaseConnection();
        $this->inUse[spl_object_id($connection)] = $connection;

        return $connection;
    }

    /** پس‌دادن اتصال: reset و بازگشت به استخر — نه نابودی */
    public function release(DatabaseConnection $connection): void
    {
        $id = spl_object_id($connection);

        if (!isset($this->inUse[$id])) {
            throw new InvalidArgumentException('این اتصال متعلق به استخر نیست');
        }

        $connection->reset();
        unset($this->inUse[$id]);
        $this->free[] = $connection;
    }

    /** یک مشتریِ منتظر (اگر بود) را از صف صدا می‌زنیم */
    public function popWaiting(): ?string
    {
        return array_shift($this->waitQueue);
    }

    public function freeCount(): int
    {
        return count($this->free);
    }

    public function inUseCount(): int
    {
        return count($this->inUse);
    }

    /** مجموع اتصال‌هایی که «تاکنون» ساخته شده‌اند (آزاد + شلوغ) */
    public function createdCount(): int
    {
        return count($this->free) + count($this->inUse);
    }
}
