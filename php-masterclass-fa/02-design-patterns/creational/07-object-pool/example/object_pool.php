<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی Object Pool (استخر اشیاء)
 * اجرا: php example/object_pool.php
 */

/** شیء گران: اتصال (شبیه‌سازی‌شده) */
final class Connection
{
    public readonly string $id;

    public function __construct()
    {
        // ساختِ اتصال واقعی چند صد میلی‌ثانیه طول می‌کشد؛ اینجا فقط شناسه می‌سازیم
        $this->id = 'conn-' . substr(bin2hex(random_bytes(3)), 0, 6);
    }

    public function query(string $sql): string
    {
        return "[{$this->id}] ← {$sql}";
    }
}

/** استخر: اشیاء گران را نگه می‌دارد و بازیافت می‌کند */
final class ConnectionPool
{
    private const int MAX = 3;

    /** @var array<int, Connection> */
    private array $free = [];

    private int $inUse = 0;

    public function acquire(): Connection
    {
        if ($this->free === [] && $this->inUse >= self::MAX) {
            throw new RuntimeException('استخر پر است؛ بعداً دوباره تلاش کن');
        }

        ++$this->inUse;

        // اگر شیء آزاد داریم بازیافتش می‌کنیم، وگرنه (و تا سقف) تازه می‌سازیم
        return array_pop($this->free) ?? new Connection();
    }

    /** شیء را دور نمی‌ریزیم؛ برای استفاده‌ی بعدی برمی‌گردانیم */
    public function release(Connection $connection): void
    {
        --$this->inUse;
        $this->free[] = $connection;
    }
}

// ---- شبیه‌سازی: سه کار، فقط یک اتصال واقعاً ساخته می‌شود ----
$pool = new ConnectionPool();

$a = $pool->acquire();
echo $a->query('SELECT 1'), ' — اکنون آزاد می‌شود', PHP_EOL;
$pool->release($a); // بلافاصله برگردانده شد

// این دو acquire دیگر new نمی‌زنند: همان اتصال بازیافت شده است
$b = $pool->acquire();
echo 'بازیافت شد؟ ', ($b === $a ? 'بله، همان شیء قبلی' : 'نه'), PHP_EOL;
$pool->release($b);

echo '✔ شیء گران‌ساخت، ساخت و دورانداخت؛ «دور بریز، از نو نساز».', PHP_EOL;
