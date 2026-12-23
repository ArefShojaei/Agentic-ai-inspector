<?php

declare(strict_types=1);

/**
 * هسته ۶ — Code Generator: CLI به سبک artisan make
 *
 * اجرا (از داخل پوشهٔ 06-code-generator):
 *   php bin/make.php make:class App\\Services\\PaymentService
 *   php bin/make.php make:controller App\\Http\\Controllers\\OrderController
 *   php bin/make.php make:service  App\\Services\\InvoiceService
 *   php bin/make.php make:enum    App\\Enums\\UserStatus
 *
 * مسیر تولید: شاخهٔ sandbox/ داخل همین پوشه (برای دمو) —
 * در پروژهٔ واقعی app/ پروژهٔ خودت.
 */

use Cores\Generator\Forge;

require __DIR__ . '/../src/Forge.php';

const TARGET_DIR = __DIR__ . '/../sandbox';

// ---------- خروجی کمک ----------
if ($argc < 3 || in_array($argv[1], ['help', '--help', '-h'], true)) {
    fwrite(STDERR, <<<'TXT'
Forge — تولید کد به سبک artisan make

استفاده:
  php bin/make.php make:class      App\Services\PaymentService
  php bin/make.php make:controller App\Http\Controllers\OrderController
  php bin/make.php make:service    App\Services\InvoiceService
  php bin/make.php make:enum       App\Enums\UserStatus

خروجی در پوشهٔ sandbox/ نوشته می‌شود.

TXT);
    exit(1);
}

$command = $argv[1];   // مثل make:class
$target  = $argv[2];   // مثل App\Services\PaymentService
$kind    = substr($command, strlen('make:'));   // class | controller | service | enum

$stubMap = [
    'class'     => 'class',
    'controller' => 'controller',
    'service'   => 'service',
    'enum'      => 'enum',
];

if (!isset($stubMap[$kind])) {
    fwrite(STDERR, "دستور ناشناخته: {$command} (موجود: " . implode('، ', array_keys($stubMap)) . ")\n");
    exit(1);
}

// Forge با مسیر ریشهٔ sandbox به‌عنوان «app»
$forge = new Forge(__DIR__ . '/../stubs');

try {
    $path = $forge->generate($stubMap[$kind], $target, baseDir: TARGET_DIR);

    // نمایش پیام موفقیت مثل artisan: "INFO Class [App\Services\PaymentService] created successfully."
    printf('INFO  %s [%s] ساخته شد → %s%s', ucfirst($kind), $target, $path, PHP_EOL);
} catch (Throwable $e) {
    fwrite(STDERR, 'ERROR ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
