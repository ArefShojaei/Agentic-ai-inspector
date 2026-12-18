<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: زمان‌بند کارها (Scheduler) با هیپ دودویی
 * اولویت کوچک‌تر = فوری‌تر؛ extract همیشه فوری‌ترین را می‌دهد. + heapsort روی داده‌ی واقعی.
 * اجرا:  php project/index.php
 */

require_once __DIR__ . '/../src/BinaryHeap.php';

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
echo '  زمان‌بند کارها با هیپ دودویی (Min-Heap)' . PHP_EOL;
echo str_repeat('=', 62) . PHP_EOL . PHP_EOL;

final class Task
{
    public function __construct(
        public readonly string $title,
        public readonly int $priority, // کوچک‌تر = فوری‌تر
    ) {
    }
}

// ---------- ۱) صف اولویت: extract همیشه کمینه ----------
echo '۱) صف اولویت — هر extract فوری‌ترین کارِ باقی‌مانده است:' . PHP_EOL;

// هیپ روی خودِ اشیاء Task با اولویتشان مقایسه می‌شود
$heap = new BinaryHeap(static fn (Task $a, Task $b): bool => $a->priority < $b->priority);

$tasks = [
    new Task('بکاپِ شبانه', 20),
    new Task('هشدار سرورِ پایین', 1),
    new Task('گزارش هفتگی', 15),
    new Task('آپدیت امنیتی', 5),
    new Task('پاک‌سازی کش', 30),
    new Task('بررسی خطای پرداخت', 2),
];

foreach ($tasks as $task) {
    $heap->insert($task);
}

echo '   (peek بدون برداشتن: «' . $heap->peek()->title . '»)' . PHP_EOL;
check('peek فوری‌ترین است', $heap->peek()->title, 'هشدار سرورِ پایین');

while (!$heap->isEmpty()) {
    $task = $heap->extract();
    echo '   اجرا: ' . $task->title . ' (اولویت ' . $task->priority . ')' . PHP_EOL;
}

// ترتیب استخراج: باید دقیقاً صعودیِ اولویت باشد
$heap2 = new BinaryHeap(static fn (Task $a, Task $b): bool => $a->priority < $b->priority);
foreach ($tasks as $task) {
    $heap2->insert($task);
}
$priorities = [];
while (!$heap2->isEmpty()) {
    $priorities[] = $heap2->extract()->priority;
}
check('اولویت‌ها صعودی استخراج شدند', $priorities, [1, 2, 5, 15, 20, 30]);

// درج وسط کار، ریشه را هم عوض می‌کند
$heap3 = new BinaryHeap(static fn (Task $a, Task $b): bool => $a->priority < $b->priority);
$heap3->insert(new Task('آ', 10));
$heap3->insert(new Task('ب', 8));
$heap3->insert(new Task('ج', 12));
echo '   درج «فوری‌تر» روی هیپِ موجود → ریشه عوض می‌شود: ';
$heap3->insert(new Task('فوراً!', 1));
echo '«' . $heap3->peek()->title . '»' . PHP_EOL;
check('ریشه بعد از درج فوری تغییر کرد', $heap3->peek()->title, 'فوراً!');

// ---------- ۲) Max-Heap ----------
echo PHP_EOL . '۲) همان هیپ، برعکس (Max-Heap):' . PHP_EOL;
$maxHeap = BinaryHeap::maxHeap();
foreach ([7, 2, 9, 4, 1, 8] as $v) {
    $maxHeap->insert($v);
}
echo '   extract: ' . $maxHeap->extract() . ' (بیشینه — بدون مرتب‌سازی کل!)' . PHP_EOL;
check('ریشه‌ی max-heap بیشینه است', $maxHeap->peek(), 8);

// ---------- ۳) heapsort روی داده‌ی واقعی ----------
echo PHP_EOL . '۳) heapsort روی زمان‌های پاسخ‌دهی (میلی‌ثانیه):' . PHP_EOL;

$responseTimes = [145, 32, 289, 45, 98, 12, 210, 67, 176, 8];
$ascending = heapSort($responseTimes, ascending: true);
$descending = heapSort($responseTimes, ascending: false);

echo '   داده: [' . implode(', ', $responseTimes) . ']' . PHP_EOL;
echo '   صعودی:  [' . implode(', ', $ascending) . ']' . PHP_EOL;
echo '   نزولی:  [' . implode(', ', $descending) . ']' . PHP_EOL;

$expectedAsc = $responseTimes;
sort($expectedAsc);
$expectedDesc = $responseTimes;
rsort($expectedDesc);
check('heapsort صعودی درست است', $ascending, $expectedAsc);
check('heapsort نزولی درست است', $descending, $expectedDesc);
check('آرایه‌ی اصلی دست‌نخورده ماند', $responseTimes, [145, 32, 289, 45, 98, 12, 210, 67, 176, 8]);

echo PHP_EOL . str_repeat('=', 62) . PHP_EOL;
echo 'نتیجه: هیپ به شما «فوری‌ترینِ» کار را با O(log n) می‌دهد،' . PHP_EOL;
echo 'بدون آنکه کل لیست را مرتب نگه دارید — همین یعنی صف اولویت.' . PHP_EOL;
