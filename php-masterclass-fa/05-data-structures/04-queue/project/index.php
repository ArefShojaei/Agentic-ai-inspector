<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: سیستم صف تیکت پشتیبانی + صف چاپ
 * ۱) صف تیکت با اولویت ساده (فوری/عادی) — دو صف FIFO
 * ۲) صف چاپ با بافر حلقه‌ای واقعی و نمایش چرخش head
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/Queue.php';

function check(string $label, mixed $actual, mixed $expected): void
{
    if ($actual !== $expected) {
        throw new RuntimeException(
            "عدم تطابق در «{$label}»: انتظار «" . var_export($expected, true)
            . '» بود، واقعیت «' . var_export($actual, true) . '»'
        );
    }
    echo "  ✔ {$label}" . PHP_EOL;
}

echo str_repeat('=', 62) . PHP_EOL;
echo '  سیستم تیکت پشتیبانی و صف چاپ' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

// ================= ۱) صف تیکت با اولویت ساده =================
echo '۱) صف تیکت پشتیبانی (فوری جلوتر از عادی):' . PHP_EOL;

final class TicketDesk
{
    private Queue $urgent;   // صف فوری
    private Queue $normal;   // صف عادی

    public function __construct()
    {
        $this->urgent = new Queue();
        $this->normal = new Queue();
    }

    public function submit(string $ticket, bool $isUrgent = false): void
    {
        ($isUrgent ? $this->urgent : $this->normal)->enqueue($ticket);
    }

    /** فوری‌ها همیشه جلوتر؛ در هر سطح FIFO برقرار است */
    public function next(): string
    {
        if (!$this->urgent->isEmpty()) {
            return '⚡ ' . $this->urgent->dequeue();
        }
        if (!$this->normal->isEmpty()) {
            return '☕ ' . $this->normal->dequeue();
        }
        throw new RuntimeException('تیکتی در صف نیست');
    }

    public function pending(): int
    {
        return $this->urgent->count() + $this->normal->count();
    }
}

$desk = new TicketDesk();
$desk->submit('T-101: ورود نمی‌شود');
$desk->submit('T-102: خطای پرداخت', isUrgent: true);
$desk->submit('T-103: تغییر ایمیل');
$desk->submit('T-104: سایت بالا نمی‌آید', isUrgent: true);
$desk->submit('T-105: درخواست فاکتور');

while ($desk->pending() > 0) {
    echo '   پاسخ‌داده شد → ' . $desk->next() . PHP_EOL;
}
check('صف خالی شد', $desk->pending(), 0);

// ترتیب FIFO درون هر سطح را جداگانه هم آزمایش می‌کنیم
$desk->submit('T-201');
$desk->submit('T-202', isUrgent: true);
$desk->submit('T-203');
$desk->submit('T-204', isUrgent: true);
check('اول فوریِ اول', $desk->next(), '⚡ T-202');
check('بعد فوریِ دوم', $desk->next(), '⚡ T-204');
check('سپس عادیِ اول', $desk->next(), '☕ T-201');
check('و در نهایت عادیِ دوم', $desk->next(), '☕ T-203');

// ================= ۲) صف چاپ با بافر حلقه‌ای =================
echo PHP_EOL . '۲) صف چاپ — بافر حلقه‌ای (چرخش head را ببینید):' . PHP_EOL;

$printer = new Queue(capacity: 4);

foreach (['report.pdf', 'photo.jpg'] as $job) {
    $printer->enqueue($job);
}
echo '   بعد از ۲ درج:  head = خانه‌ی ' . $printer->headIndex() . '، صف: ['
    . implode(', ', $printer->toArray()) . ']' . PHP_EOL;

$printer->dequeue(); // report.pdf چاپ شد
foreach (['invoice.pdf', 'poster.png'] as $job) {
    $printer->enqueue($job);
}
echo '   بعد از ۱ چاپ و ۲ درج: head = خانه‌ی ' . $printer->headIndex()
    . ' (دور زد!)، صف: [' . implode(', ', $printer->toArray()) . ']' . PHP_EOL;

check('FIFO واقعی', $printer->dequeue(), 'photo.jpg');
check('head دو خانه جلو رفته و دور زده', $printer->headIndex(), 2);

$printer->enqueue('book.pdf');
echo '   درج book.pdf → head = خانه‌ی ' . $printer->headIndex() . '، صف: ['
    . implode(', ', $printer->toArray()) . ']' . PHP_EOL;
check('ترتیب صف حفظ شد', $printer->toArray(), ['invoice.pdf', 'poster.png', 'book.pdf']);

// ================= ۳) صف دوطرفه =================
echo PHP_EOL . '۳) صف دوطرفه (Deque): تاریخچه‌ی مرورگر با دکمه‌ی «جلو»' . PHP_EOL;

$history = new Deque();
foreach (['google.com', 'github.com', 'php.net'] as $page) {
    $history->pushBack($page);
}
$history->pushFront('start.page'); // صفحه‌ی خانه
echo '   ' . implode(' → ', $history->toArray()) . PHP_EOL;
check('pushFront', $history->popFront(), 'start.page');
check('popBack (دکمه‌ی جلو)', $history->popBack(), 'php.net');
check('مانده‌ی تاریخچه', $history->toArray(), ['google.com', 'github.com']);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: در صف حلقه‌ای، dequeue فقط یک اشاره‌گر را می‌چرخاند؛' . PHP_EOL;
echo 'در حالی که array_shift داخلی کل آرایه را جابه‌جا می‌کند (O(n)).' . PHP_EOL;
