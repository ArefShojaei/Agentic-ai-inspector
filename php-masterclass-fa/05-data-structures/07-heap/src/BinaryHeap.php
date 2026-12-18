<?php

declare(strict_types=1);

/**
 * هیپ دودویی (Binary Heap) — Min/Max + heapsort
 *
 * هیپ یک آرایه‌ی «تقریباً کامل» است که فقط قانون والد/فرزند را نگه می‌دارد:
 * برای min-heap: والِد ≤ فرزند. ریشه همیشه کمینه است — بدون مرتب‌سازی کامل.
 * جای فرزندان در آرایه: چپ = 2i+1، راست = 2i+2.
 *
 * جدول پیچیدگی:
 * | عملیات  | پیچیدگی | توضیح |
 * |---------|---------|-------|
 * | insert  | O(log n) | sift-up تا ریشه |
 * | extract | O(log n) | جایگزینی ریشه + sift-down |
 * | peek    | O(1)     | فقط ریشه |
 * | heapsort| O(n log n) | n درج + n استخراج |
 */
final class BinaryHeap
{
    /** @var array<int, mixed> */
    private array $data = [];

    /** تابع مقایسه: true یعنی a اولویتِ بالاتر (بالاتر = نزدیک‌تر به ریشه) دارد */
    private Closure $hasHigherPriority;

    public function __construct(?Closure $hasHigherPriority = null)
    {
        // پیش‌فرض: min-heap (عدد کوچک‌تر = اولویت بالاتر)
        $this->hasHigherPriority = $hasHigherPriority ?? static fn (mixed $a, mixed $b): bool => $a < $b;
    }

    /** هیپ بیشینه (عدد بزرگ‌تر روی ریشه) */
    public static function maxHeap(): self
    {
        return new self(static fn (mixed $a, mixed $b): bool => $a > $b);
    }

    public function insert(mixed $value): void
    {
        $this->data[] = $value;
        $this->siftUp(count($this->data) - 1);
    }

    /** برداشتن عنصر ریشه (کمینه/بیشینه) */
    public function extract(): mixed
    {
        if ($this->data === []) {
            throw new RuntimeException('هیپ خالی است');
        }
        $top = $this->data[0];
        $last = array_pop($this->data);
        if ($this->data !== []) {
            $this->data[0] = $last; // آخرین عنصر می‌آید روی ریشه
            $this->siftDown(0);
        }
        return $top;
    }

    public function peek(): mixed
    {
        if ($this->data === []) {
            throw new RuntimeException('هیپ خالی است');
        }
        return $this->data[0];
    }

    public function count(): int
    {
        return count($this->data);
    }

    public function isEmpty(): bool
    {
        return $this->data === [];
    }

    /** بالا بردن عنصر تازه‌درج‌شده تا جای درستش */
    private function siftUp(int $i): void
    {
        while ($i > 0) {
            $parent = intdiv($i - 1, 2);
            if (!($this->hasHigherPriority)($this->data[$i], $this->data[$parent])) {
                break; // والد از ما اولویت بالاتر دارد؛ جای ما همین است
            }
            [$this->data[$i], $this->data[$parent]] = [$this->data[$parent], $this->data[$i]];
            $i = $parent;
        }
    }

    /** فرور دادن ریشه‌ی تازه تا جای درستش */
    private function siftDown(int $i): void
    {
        $n = count($this->data);
        while (true) {
            $left = 2 * $i + 1;
            $right = 2 * $i + 2;
            $best = $i;
            if ($left < $n && ($this->hasHigherPriority)($this->data[$left], $this->data[$best])) {
                $best = $left;
            }
            if ($right < $n && ($this->hasHigherPriority)($this->data[$right], $this->data[$best])) {
                $best = $right;
            }
            if ($best === $i) {
                return; // هیچ فرزندی اولویت بالاتری ندارد
            }
            [$this->data[$i], $this->data[$best]] = [$this->data[$best], $this->data[$i]];
            $i = $best;
        }
    }
}

/**
 * مرتب‌سازی هیپی: همه را در min-heap می‌ریزیم و یکی‌یکی ریشه برمی‌داریم → صعودی.
 * @param array<int, mixed> $items
 * @return array<int, mixed>
 */
function heapSort(array $items, bool $ascending = true): array
{
    $heap = $ascending ? new BinaryHeap() : BinaryHeap::maxHeap();
    foreach ($items as $item) {
        $heap->insert($item);
    }
    $out = [];
    while (!$heap->isEmpty()) {
        $out[] = $heap->extract();
    }
    return $out;
}
