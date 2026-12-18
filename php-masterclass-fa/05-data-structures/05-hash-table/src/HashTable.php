<?php

declare(strict_types=1);

/**
 * هش‌تیبل دست‌ساز (Chaining) + کش LRU (هش‌تیبل + لیست دوطرفه)
 *
 * جدول پیچیدگی (هش‌تیبل — میانگین):
 * | عملیات | پیچیدگی | بدترین حالت (همه در یک زنجیره) |
 * |--------|---------|-------------------------------|
 * | set / get / has / delete | O(1) میانگین | O(n) |
 *
 * جدول پیچیدگی (LRU Cache):
 * | عملیات | پیچیدگی | نکته |
 * |--------|---------|------|
 * | put / get | O(1) | هش‌تیبل مکان گره را O(1) پیدا می‌کند؛ جابه‌جایی گره در لیست دوطرفه O(1) |
 */

/** هش‌تیبل با برخوردhandling زنجیره‌ای (Separate Chaining) */
final class HashTable
{
    /** @var array<int, array<int, array{0: string, 1: mixed}>> هر سطل یک زنجیره از جفت‌های [کلید، مقدار] */
    private array $buckets = [];

    private int $bucketCount;
    private int $size = 0;

    public int $resizes = 0;   // تعداد rehash ها
    public int $collisions = 0; // چند بار کلید به سطلِ پر خورد

    public function __construct(int $bucketCount = 8)
    {
        if ($bucketCount < 1) {
            throw new InvalidArgumentException('تعداد سطل‌ها باید حداقل ۱ باشد');
        }
        $this->bucketCount = $bucketCount;
        $this->buckets = array_fill(0, $bucketCount, []);
    }

    /** تابع هش چندجمله‌ای (polynomial rolling): h = h*31 + ord(c) */
    private function hash(string $key): int
    {
        $h = 0;
        $len = strlen($key);
        for ($i = 0; $i < $len; $i++) {
            $h = (($h * 31) + ord($key[$i])) & 0x7FFFFFFF; // جلوگیری از سرریز
        }
        return $h % $this->bucketCount;
    }

    public function set(string $key, mixed $value): void
    {
        $bucket = $this->hash($key);
        foreach ($this->buckets[$bucket] as $i => $entry) {
            if ($entry[0] === $key) {
                $this->buckets[$bucket][$i][1] = $value; // کلید موجود؛ فقط بروزرسانی
                return;
            }
        }
        if ($this->buckets[$bucket] !== []) {
            $this->collisions++;
        }
        $this->buckets[$bucket][] = [$key, $value];
        $this->size++;
        $this->resizeIfNeeded();
    }

    /** مقدار کلید یا null (برای تفکیک «موجود با مقدار null» از has() استفاده کنید) */
    public function get(string $key): mixed
    {
        $bucket = $this->hash($key);
        foreach ($this->buckets[$bucket] as $entry) {
            if ($entry[0] === $key) {
                return $entry[1];
            }
        }
        return null;
    }

    public function has(string $key): bool
    {
        $bucket = $this->hash($key);
        foreach ($this->buckets[$bucket] as $entry) {
            if ($entry[0] === $key) {
                return true;
            }
        }
        return false;
    }

    public function delete(string $key): bool
    {
        $bucket = $this->hash($key);
        foreach ($this->buckets[$bucket] as $i => $entry) {
            if ($entry[0] === $key) {
                array_splice($this->buckets[$bucket], (int) $i, 1);
                $this->size--;
                return true;
            }
        }
        return false;
    }

    public function count(): int
    {
        return $this->size;
    }

    public function bucketCount(): int
    {
        return $this->bucketCount;
    }

    public function loadFactor(): float
    {
        return $this->size / $this->bucketCount;
    }

    /** @return array<int, int> تعداد عناصر هر سطل — برای نمایش توزیع */
    public function bucketSizes(): array
    {
        return array_map(count(...), $this->buckets);
    }

    /** اگر ضریب بار از ۰٫۷۵ گذشت: دوبرابر کردن سطل‌ها و rehash همه‌ی کلیدها */
    private function resizeIfNeeded(): void
    {
        if ($this->loadFactor() <= 0.75) {
            return;
        }
        $entries = [];
        foreach ($this->buckets as $chain) {
            foreach ($chain as $entry) {
                $entries[] = $entry;
            }
        }
        $this->bucketCount *= 2;
        $this->buckets = array_fill(0, $this->bucketCount, []);
        $this->size = 0;
        foreach ($entries as [$key, $value]) {
            $this->set($key, $value); // با تعداد سطل جدید هش می‌شود
        }
        $this->resizes++;
    }
}

/** گره‌ی لیست دوطرفه‌ی داخلی کش LRU */
final class LruNode
{
    public ?LruNode $prev = null;
    public ?LruNode $next = null;

    public function __construct(
        public readonly string $key,
        public mixed $value,
        public readonly ?int $expiresAt = null, // زمان انقضا بر حسب ثانیه (nullable = بی‌نهایت)
    ) {
    }
}

/**
 * کش LRU با هش‌تیبل + لیست دوطرفه:
 * هش‌تیبل «کجا» را O(1) پیدا می‌کند، لیست دوطرفه «جدایی» و «صف‌بندی» را O(1).
 */
final class LruCache
{
    /** @var array<string, LruNode> همان هش‌تیبل داخلی PHP — در پروژه‌ی واقعی از HashTable دست‌ساز هم می‌شود */
    private array $map = [];

    private ?LruNode $head = null; // MRU: تازه‌ترین استفاده
    private ?LruNode $tail = null; // LRU: قدیمی‌ترین استفاده — قربانی eviction

    private int $capacity;

    /** @var callable(): int ساعت تزریقی — برای تستِ قطعی TTL */
    private $clock;

    /** @var array<int, array{key: string, reason: string}> گزارش اخراج‌ها */
    private array $evictions = [];

    /** @param callable(): int|null $clock */
    public function __construct(int $capacity, ?callable $clock = null)
    {
        if ($capacity < 1) {
            throw new InvalidArgumentException('ظرفیت کش باید حداقل ۱ باشد');
        }
        $this->capacity = $capacity;
        $this->clock = $clock ?? static fn (): int => time();
    }

    /** درج/بروزرسانی؛ اگر ظرفیت پر شد، LRU اخراج می‌شود */
    public function put(string $key, mixed $value, ?int $ttl = null): void
    {
        $now = ($this->clock)();
        if (isset($this->map[$key])) {
            $node = $this->map[$key];
            $node->value = $value;
            $this->detach($node);
            $this->pushFront(newNode: false, node: $node);
            return; // مقدار قبلی در محل بود؛ ظرفیت تغییری نکرد
        }
        $node = new LruNode($key, $value, $ttl === null ? null : $now + $ttl);
        $this->map[$key] = $node;
        $this->pushFront(newNode: true, node: $node);

        if (count($this->map) > $this->capacity) {
            $victim = $this->tail; // کمترین استفاده‌ی اخیر
            $this->detach($victim);
            unset($this->map[$victim->key]);
            $this->evictions[] = ['key' => $victim->key, 'reason' => 'lru'];
        }
    }

    /** مقدار یا null در miss (منقضی یا غایب) — دسترسی، عنصر را MRU می‌کند */
    public function get(string $key): mixed
    {
        $now = ($this->clock)();
        if (!isset($this->map[$key])) {
            return null;
        }
        $node = $this->map[$key];
        if ($node->expiresAt !== null && $node->expiresAt <= $now) {
            $this->detach($node);
            unset($this->map[$key]);
            $this->evictions[] = ['key' => $key, 'reason' => 'expired'];
            return null;
        }
        $this->detach($node); // تازه استفاده شده → برو اول صف
        $this->pushFront(newNode: false, node: $node);
        return $node->value;
    }

    /** @return array<int, array{key: string, reason: string}> */
    public function evictions(): array
    {
        return $this->evictions;
    }

    /** @return array<int, string> کلیدها از MRU به LRU */
    public function keys(): array
    {
        $out = [];
        for ($n = $this->head; $n !== null; $n = $n->next) {
            $out[] = $n->key;
        }
        return $out;
    }

    public function count(): int
    {
        return count($this->map);
    }

    /** جدا کردن گره از لیست — O(1) چون prev/next داریم */
    private function detach(LruNode $node): void
    {
        if ($node->prev !== null) {
            $node->prev->next = $node->next;
        } else {
            $this->head = $node->next;
        }
        if ($node->next !== null) {
            $node->next->prev = $node->prev;
        } else {
            $this->tail = $node->prev;
        }
        $node->prev = $node->next = null;
    }

    /** افزودن گره به ابتدای لیست (MRU) */
    private function pushFront(bool $newNode, LruNode $node): void
    {
        $node->prev = null;
        $node->next = $this->head;
        if ($this->head !== null) {
            $this->head->prev = $node;
        } else {
            $this->tail = $node;
        }
        $this->head = $node;
    }
}
