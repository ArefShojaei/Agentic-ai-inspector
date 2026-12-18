<?php

declare(strict_types=1);

require_once __DIR__ . '/UserController.php';

echo "=== دموی «قبل»: new مستقیم داخل کنترلر ===" . PHP_EOL . PHP_EOL;

$controller = new UserController();
echo $controller->showProfile(7) . PHP_EOL;

echo PHP_EOL;
echo 'درد: فردا PostgreSQL می‌آید؟ باید «UserController» را باز و ویرایش کنیم.' . PHP_EOL;
echo 'این یعنی ماژول سطح‌بالا (کنترلر) به ماژول سطح‌پایین (MySQL) وابسته است؛' . PHP_EOL;
echo 'در حالی که قانونِ DIP می‌گوید هر دو باید به انتزاع تکیه کنند.' . PHP_EOL;
