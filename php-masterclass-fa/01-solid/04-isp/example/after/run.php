<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/Salarable.php';
require_once __DIR__ . '/Restable.php';
require_once __DIR__ . '/ContractSignable.php';
require_once __DIR__ . '/HumanWorker.php';
require_once __DIR__ . '/RobotWorker.php';

echo "=== دموی «بعد»: هر نقش، یک رابطِ ریز ===" . PHP_EOL . PHP_EOL;

/** واحد کار: فقط با Workable کار دارد — حتی خبر از وجود حقوق و مرخصی ندارد */
function runShift(Workable $worker): void
{
    echo $worker->work(8) . PHP_EOL;
}

/** واحد حقوق: فقط با Salarable — ربات اصلاً مجاز به ورود نیست */
function paySalary(Salarable $worker): void
{
    echo 'حقوق: ' . number_format($worker->getSalary()) . ' تومان' . PHP_EOL;
}

$human = new HumanWorker('سارا');
$robot = new RobotWorker('ROB-7');

runShift($human);
runShift($robot);
echo PHP_EOL;
paySalary($human); // برای ربات نه try/catch لازم است نه if؛ خودِ نوع راه را بسته

echo PHP_EOL . '--- تست مرزی: ربات به واحد حقوق؟ ---' . PHP_EOL;
try {
    /** @phpstan-ignore-next-line عمداً خطای نوع می‌گیریم */
    paySalary($robot);
} catch (TypeError $e) {
    echo '✔ همان مرز رد شد: ' . substr($e->getMessage(), 0, 80) . '...' . PHP_EOL;
}

echo PHP_EOL;
echo 'نتیجه: هیچ کلاسی متدی را که به کارش نمی‌آید پیاده نمی‌کند؛' . PHP_EOL;
echo 'هر واحد سازمانی فقط به رابطِ خودش وابسته است — یعنی ISP.' . PHP_EOL;
