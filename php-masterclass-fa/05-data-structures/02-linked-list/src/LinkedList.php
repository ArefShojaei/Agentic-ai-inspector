<?php

declare(strict_types=1);

/**
 * لیست پیوندی یک‌طرفه (Singly Linked List) + لیست پیوندی دوطرفه (Doubly Linked List)
 *
 * در لیست پیوندی، عناصر در خانه‌های پراکنده‌ی حافظه (گره/Node) زندگی می‌کنند
 * و فقط با اشاره‌گر به هم وصل‌اند؛ برخلاف آرایه هیچ جابه‌جایی‌ای لازم نیست.
 *
 * جدول پیچیدگی (لیست یک‌طرفه):
 * | عملیات           | پیچیدگی | توضیح                                    |
 * |------------------|---------|------------------------------------------|
 * | pushFront        | O(1)    | فقط head عوض می‌شود                       |
 * | push (انتها)     | O(n)    | باید تا انتها پیاده رویم (tail نگه نمی‌داریم) |
 * | insertAt/removeAt| O(n)    | پیمایش تا اندیس + خودِ درج/حذف O(1)        |
 * | find             | O(n)    | جستجوی خطی؛ دسترسی تصادفی نداریم          |
 * | reverse          | O(n)    | بازچینش سه‌گانه‌ی اشاره‌گرها               |
 *
 * جدول پیچیدگی (لیست دوطرفه با head و tail):
 * | pushFront/pushBack/popFront/popBack | O(1) | دسترسی دو سر |
 * | insertAt/removeAt/at               | O(n) | پیمایش از نزدیک‌ترین سر |
 * | reverse                            | O(n) | جابه‌جایی prev/next هر گره |
 */

/** گره‌ی لیست یک‌طرفه */
final class Node
{
    public function __construct(
        public mixed $value,
        public ?Node $next = null,
    ) {
    }
}

/** لیست پیوندی یک‌طرفه */
final class LinkedList
{
    private ?Node $head = null;
    private int $size = 0;

    /** افزودن به ابتدا — O(1) */
    public function pushFront(mixed $value): void
    {
        $this->head = new Node($value, $this->head);
        $this->size++;
    }

    /** افزودن به انتها — O(n): باید تا آخرین گره پیاده رویم */
    public function push(mixed $value): void
    {
        $node = new Node($value);
        if ($this->head === null) {
            $this->head = $node;
        } else {
            $current = $this->head;
            while ($current->next !== null) {
                $current = $current->next;
            }
            $current->next = $node;
        }
        $this->size++;
    }

    /** درج در اندیس دلخواه (0 تا size) — O(n) */
    public function insertAt(int $index, mixed $value): void
    {
        if ($index < 0 || $index > $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        if ($index === 0) {
            $this->pushFront($value);
            return;
        }
        $prev = $this->head;
        for ($i = 0; $i < $index - 1; $i++) {
            $prev = $prev->next;
        }
        $prev->next = new Node($value, $prev->next);
        $this->size++;
    }

    /** حذف از اندیس دلخواه و بازگرداندن مقدار — O(n) */
    public function removeAt(int $index): mixed
    {
        if ($index < 0 || $index >= $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        if ($index === 0) {
            $value = $this->head->value;
            $this->head = $this->head->next;
            $this->size--;
            return $value;
        }
        $prev = $this->head;
        for ($i = 0; $i < $index - 1; $i++) {
            $prev = $prev->next;
        }
        $value = $prev->next->value;
        $prev->next = $prev->next->next; // گره‌ی وسط از زنجیره خارج شد — بدون جابه‌جایی بقیه
        $this->size--;
        return $value;
    }

    /** جستجوی خطی — O(n)؛ اندیس یا -1 */
    public function find(mixed $value): int
    {
        $current = $this->head;
        $i = 0;
        while ($current !== null) {
            if ($current->value === $value) {
                return $i;
            }
            $current = $current->next;
            $i++;
        }
        return -1;
    }

    /** وارونه‌سازی تکراری با سه اشاره‌گر — O(n) */
    public function reverse(): void
    {
        $prev = null;
        $current = $this->head;
        while ($current !== null) {
            $next = $current->next; // گره بعدی را نگه دار
            $current->next = $prev; // جهت لینک را برعکس کن
            $prev = $current;       // یک قدم جلو برو
            $current = $next;
        }
        $this->head = $prev;
    }

    public function count(): int
    {
        return $this->size;
    }

    /** @return array<int, mixed> */
    public function toArray(): array
    {
        $out = [];
        for ($c = $this->head; $c !== null; $c = $c->next) {
            $out[] = $c->value;
        }
        return $out;
    }
}

/** گره‌ی لیست دوطرفه: هم prev هم next دارد */
final class DoubleNode
{
    public function __construct(
        public mixed $value,
        public ?DoubleNode $prev = null,
        public ?DoubleNode $next = null,
    ) {
    }
}

/** لیست پیوندی دوطرفه با head و tail */
final class DoublyLinkedList
{
    private ?DoubleNode $head = null;
    private ?DoubleNode $tail = null;
    private int $size = 0;

    /** افزودن به ابتدا — O(1) */
    public function pushFront(mixed $value): void
    {
        $node = new DoubleNode($value, null, $this->head);
        if ($this->head !== null) {
            $this->head->prev = $node;
        } else {
            $this->tail = $node; // لیست خالی بود؛ این گره ته هم هست
        }
        $this->head = $node;
        $this->size++;
    }

    /** افزودن به انتها — O(1) (مزیت نگه‌داشتن tail) */
    public function pushBack(mixed $value): void
    {
        $node = new DoubleNode($value, $this->tail, null);
        if ($this->tail !== null) {
            $this->tail->next = $node;
        } else {
            $this->head = $node;
        }
        $this->tail = $node;
        $this->size++;
    }

    /** برداشتن از ابتدا — O(1) */
    public function popFront(): mixed
    {
        $this->assertNotEmpty();
        $value = $this->head->value;
        $this->head = $this->head->next;
        if ($this->head === null) {
            $this->tail = null;
        } else {
            $this->head->prev = null;
        }
        $this->size--;
        return $value;
    }

    /** برداشتن از انتها — O(1) */
    public function popBack(): mixed
    {
        $this->assertNotEmpty();
        $value = $this->tail->value;
        $this->tail = $this->tail->prev;
        if ($this->tail === null) {
            $this->head = null;
        } else {
            $this->tail->next = null;
        }
        $this->size--;
        return $value;
    }

    /** دسترسی به مقدار اندیس — O(n) (از سرِ نزدیک‌تر) */
    public function at(int $index): mixed
    {
        if ($index < 0 || $index >= $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        if ($index < $this->size / 2) { // از head
            $c = $this->head;
            for ($i = 0; $i < $index; $i++) {
                $c = $c->next;
            }
        } else { // از tail
            $c = $this->tail;
            for ($i = $this->size - 1; $i > $index; $i--) {
                $c = $c->prev;
            }
        }
        return $c->value;
    }

    /** درج در اندیس دلخواه — O(n) پیمایش + O(1) خودِ درج */
    public function insertAt(int $index, mixed $value): void
    {
        if ($index < 0 || $index > $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        if ($index === 0) {
            $this->pushFront($value);
            return;
        }
        if ($index === $this->size) {
            $this->pushBack($value);
            return;
        }
        $after = $this->head;
        for ($i = 0; $i < $index; $i++) {
            $after = $after->next;
        }
        $node = new DoubleNode($value, $after->prev, $after);
        $after->prev->next = $node;
        $after->prev = $node;
        $this->size++;
    }

    /** حذف از اندیس دلخواه — O(n) پیمایش + O(1) خودِ حذف */
    public function removeAt(int $index): mixed
    {
        if ($index < 0 || $index >= $this->size) {
            throw new OutOfRangeException("اندیس {$index} خارج از بازه‌ی مجاز است");
        }
        if ($index === 0) {
            return $this->popFront();
        }
        if ($index === $this->size - 1) {
            return $this->popBack();
        }
        $victim = $this->head;
        for ($i = 0; $i < $index; $i++) {
            $victim = $victim->next;
        }
        $victim->prev->next = $victim->next; // دو همسایه به هم وصل می‌شوند
        $victim->next->prev = $victim->prev;
        $this->size--;
        return $victim->value;
    }

    /** جستجوی خطی — O(n) */
    public function find(mixed $value): int
    {
        $i = 0;
        for ($c = $this->head; $c !== null; $c = $c->next, $i++) {
            if ($c->value === $value) {
                return $i;
            }
        }
        return -1;
    }

    /** وارونه‌سازی با جابه‌جایی prev/next هر گره — O(n) */
    public function reverse(): void
    {
        $c = $this->head;
        while ($c !== null) {
            [$c->prev, $c->next] = [$c->next, $c->prev]; // جابه‌جایی دوطرفه
            $c = $c->prev; // بعد از جابه‌جایی، prev همان next قبلی است
        }
        [$this->head, $this->tail] = [$this->tail, $this->head];
    }

    public function count(): int
    {
        return $this->size;
    }

    /** @return array<int, mixed> از head تا tail */
    public function toArray(): array
    {
        $out = [];
        for ($c = $this->head; $c !== null; $c = $c->next) {
            $out[] = $c->value;
        }
        return $out;
    }

    /** @return array<int, mixed> از tail تا head (برای اثبات دوطرفه بودن) */
    public function toArrayReverse(): array
    {
        $out = [];
        for ($c = $this->tail; $c !== null; $c = $c->prev) {
            $out[] = $c->value;
        }
        return $out;
    }

    private function assertNotEmpty(): void
    {
        if ($this->size === 0) {
            throw new RuntimeException('لیست خالی است');
        }
    }
}
