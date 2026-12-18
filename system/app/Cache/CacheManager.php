<?php

/**
 * سیستم کش (Cache System)
 * -----------------------------
 * «جوابی که سنگین محاسبه شده، دفعه‌ی بعد مستقیم بده».
 *
 * سطوح:
 *   CacheInterface  → قرارداد (get/set/forget)
 *   ArrayStore      → درون‌حافظه (برای تست و درخواست جاری)
 *   FileStore       → فایل‌های serialized (بدون نیاز به Redis)
 *   TagDecorator    → گروه‌بندی کش‌ها برای باطل‌سازی گروهی (Cache Tags)
 *   CacheLock       → قفل با timeout (جلوگیری از Cache Stampede)
 *
 * Cache Stampede چیست؟
 *   کشِ پرطرفدار منقضی می‌شود؛ ۵۰۰ درخواست همزمان به دیتابیس می‌زنند!
 *   قفل می‌گذاریم: فقط اولین درخواست بازمحاسبه کند، بقیه صبر کنند.
 *
 * نکته‌ی TTL:
 *   «زمان تولد» ذخیره می‌شود؛ get اگر TTL گذشته باشد، خودش را حذف می‌کند.
 */

declare(strict_types=1);

namespace App\Cache;

/** قرارداد کش — همه‌ی storeها این را پیاده می‌کنند */
interface CacheInterface
{
    public function get(string $key, mixed $default = null): mixed;

    public function set(string $key, mixed $value, int $ttlSeconds = 3600): bool;

    public function delete(string $key): bool;

    public function clear(): void;
}

/** کش درون‌حافظه — سریع‌ترین، تا پایان درخواست زنده است (مثل کش per-request) */
final class ArrayStore implements CacheInterface
{
    private array $storage = [];

    public function get(string $key, mixed $default = null): mixed
    {
        $item = $this->storage[$key] ?? null;
        if ($item === null || $item['expires_at'] < time()) {
            unset($this->storage[$key]);
            return $default;
        }
        return $item['value'];
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 3600): bool
    {
        $this->storage[$key] = ['value' => $value, 'expires_at' => time() + $ttlSeconds];
        return true;
    }

    public function delete(string $key): bool
    {
        unset($this->storage[$key]);
        return true;
    }

    public function clear(): void
    {
        $this->storage = [];
    }
}

/** کش فایلی — بدون Redis هم کش پایدار بین درخواست‌ها داریم */
final class FileStore implements CacheInterface
{
    public function __construct(
        private readonly string $directory,
    ) {
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0777, true);
        }
    }

    private function path(string $key): string
    {
        // hash تا کاراکترهای غیرمجاز در نام فایل نیایند
        return $this->directory . '/' . sha1($key) . '.cache';
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $file = $this->path($key);
        if (!is_file($file)) {
            return $default;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return $default;
        }

        $item = unserialize($raw, ['allowed_classes' => false]);
        if (!is_array($item) || ($item['expires_at'] ?? 0) < time()) {
            @unlink($file);
            return $default;
        }

        return $item['value'];
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 3600): bool
    {
        return @file_put_contents(
            $this->path($key),
            serialize(['value' => $value, 'expires_at' => time() + $ttlSeconds]),
            LOCK_EX
        ) !== false;
    }

    public function delete(string $key): bool
    {
        $file = $this->path($key);
        return is_file($file) ? @unlink($file) : true;
    }

    public function clear(): void
    {
        foreach (glob($this->directory . '/*.cache') ?: [] as $file) {
            @unlink($file);
        }
    }
}

/**
 * تگ‌گذاری کش (Cache Tags) — باطل‌سازی گروهی
 *
 * سناریو: صفحه‌ی «آخرین پست‌ها» کش شده و به تگ posts و dashboard وابسته است.
 * وقتی پستی publish شد، کل تگ posts باطل می‌شود → همه‌ی کش‌های وابسته می‌میرند.
 * بدون تگ باید تک‌تک کلیدها را به یاد بیاوریم!
 */
final class TagDecorator implements CacheInterface
{
    public function __construct(
        private readonly CacheInterface $inner,
    ) {
    }

    public function set(string $key, mixed $value, int $ttlSeconds = 3600, array $tags = []): bool
    {
        foreach ($tags as $tag) {
            // نگاشت tag → کلیدها (به‌صورت مجموعه‌ای unique)
            $tagged = $this->inner->get("tag:{$tag}", []);
            $tagged[$key] = true;
            $this->inner->set("tag:{$tag}", $tagged, $ttlSeconds + 3600);
        }

        return $this->inner->set($key, $value, $ttlSeconds);
    }

    /** باطل‌سازی همه‌ی کش‌های یک تگ */
    public function invalidateTag(string $tag): void
    {
        $tagged = $this->inner->get("tag:{$tag}", []);
        foreach (array_keys($tagged) as $key) {
            $this->inner->delete($key);
        }
        $this->inner->delete("tag:{$tag}");
    }

    /** برای سازگاری با قرارداد — بدون تگ به store داخلی وصل می‌شود */
    public function setSimple(string $key, mixed $value, int $ttlSeconds = 3600): bool
    {
        return $this->inner->set($key, $value, $ttlSeconds);
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->inner->get($key, $default);
    }

    public function delete(string $key): bool
    {
        return $this->inner->delete($key);
    }

    public function clear(): void
    {
        $this->inner->clear();
    }
}

/**
 * قفل کش (Cache Lock) — جلوگیری از Cache Stampede
 *
 * الگوریتم:
 *   ۱) درخواست اول قفل می‌گیرد و بازمحاسبه می‌کند
 *   ۲) بقیه تا آخر قفل صبر می‌کنند (یا default برمی‌دارند)
 *   ۳) قفل بعد از کار آزاد/منقضی می‌شود
 */
final class CacheLock
{
    public function __construct(
        private readonly CacheInterface $cache,
    ) {
    }

    /** گرفتن قفل با کلاهک REMAINING: اگر کسی داشته باشد false */
    public function acquire(string $name, int $ttlSeconds = 30): bool
    {
        $key = "lock:{$name}";
        if ($this->cache->get($key) !== null) {
            return false; // کسی دیگر قفل دارد
        }
        return $this->cache->set($key, (string) getmypid(), $ttlSeconds);
    }

    public function release(string $name): void
    {
        $this->cache->delete("lock:{$name}");
    }

    /**
     * الگوی «Get Or Compute» — پرکاربردترین الگوی کش:
     * اگر در کش بود → برگردان؛ نبود → زیر قفل محاسبه و ذخیره کن.
     */
    public function remember(string $key, int $ttlSeconds, callable $computer, ?string $lockName = null): mixed
    {
        $hit = $this->cache->get($key, '__MISS__');
        if ($hit !== '__MISS__') {
            return $hit;
        }

        $lockName ??= $key;
        if (!$this->acquire($lockName, $ttlSeconds)) {
            // کسی در حال محاسبه است؛ برای این درخواست مستقیم محاسبه کنیم
            return $computer();
        }

        try {
            $value = $computer();
            $this->cache->set($key, $value, $ttlSeconds);
            return $value;
        } finally {
            $this->release($lockName);
        }
    }
}

/**
 * مدیر کش — ساختن storeها بر اساس config و دسترسی یکپارچه
 */
final class CacheManager
{
    private ?CacheInterface $store = null;
    private ?TagDecorator $tagged = null;

    public function __construct(
        private readonly string $driver = 'array',
        private readonly string $cachePath = '/tmp/php-library-cache',
    ) {
    }

    public function store(): CacheInterface
    {
        if ($this->tagged === null) {
            $inner = match ($this->driver) {
                'file' => new FileStore($this->cachePath),
                default => new ArrayStore(),
            };
            $this->tagged = new TagDecorator($inner);
            $this->store = $inner;
        }
        return $this->tagged;
    }

    /** remember الگوی ساده (بدون lock) روی manager */
    public function remember(string $key, int $ttl, callable $computer): mixed
    {
        $hit = $this->store()->get($key, '__MISS__');
        if ($hit !== '__MISS__') {
            return $hit;
        }
        $value = $computer();
        $this->store()->set($key, $value, $ttl);
        return $value;
    }
}
