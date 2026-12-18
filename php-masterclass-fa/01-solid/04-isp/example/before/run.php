<?php

declare(strict_types=1);

require_once __DIR__ . '/Worker.php';
require_once __DIR__ . '/HumanWorker.php';
require_once __DIR__ . '/RobotWorker.php';

echo "=== دموی «قبل»: اینترفیسِ چاق Worker ===" . PHP_EOL . PHP_EOL;

/** @var array<int, Worker> $workers */
$workers = [
    new HumanWorker('سارا'),
    new RobotWorker('ROB-7'),
];

// واحد حقوق و دستمزد فقط حقوق می‌خواهد؛ اما کل قرارداد را واردِ سیستم کرده
foreach ($workers as $worker) {
    echo $worker->work(8) . PHP_EOL;

    try {
        echo 'حقوق: ' . number_format($worker->getSalary()) . ' تومان' . PHP_EOL;
    } catch (BadMethodCallException $e) {
        echo '✘ سیستم حقوق درست کار نمی‌کند: ' . $e->getMessage() . PHP_EOL;
    }
}

echo PHP_EOL . 'مدیر منابع انسانی برای همه مرخصی ثبت می‌کند...' . PHP_EOL;
try {
    echo $workers[1]->takeVacation(3) . PHP_EOL; // ربات!
} catch (BadMethodCallException $e) {
    echo '✘ ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL;
echo 'درد: سیستم‌هایی که فقط «کار» یا فقط «امضا» می‌خواهند هم به حقوق و مرخصی وابسته‌اند.' . PHP_EOL;
echo 'همه‌جا شرط و try/catch لازم است؛ یعنی اینترفیس، به‌جای ابزار، مانع شده.' . PHP_EOL;
