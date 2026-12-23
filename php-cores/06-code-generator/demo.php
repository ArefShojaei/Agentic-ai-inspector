<?php

declare(strict_types=1);

/**
 * هسته ۶ — Code Generator: اجرای دمو
 * اجرا:  php demo.php
 */

require __DIR__ . '/src/Forge.php';

use Cores\Generator\Forge;

$forge      = new Forge(__DIR__ . '/stubs');
$sandboxDir = __DIR__ . '/sandbox';

echo '== 1) تولید Service از قالب ==';
echo PHP_EOL;

$path = $forge->generate('service', 'App\Services\InvoiceService', baseDir: $sandboxDir);
printf('  فایل تولیدشده: %s%s', $path, PHP_EOL . PHP_EOL);

echo '== 2) محتوای تولیدشده (همان چیزی که در فایل است) ==' . PHP_EOL . PHP_EOL;

echo (string) file_get_contents($path);

echo PHP_EOL . '== 3) تولید Controller (امضاهای هستهٔ ۳ را دارد) ==' . PHP_EOL;

$controllerPath = $forge->generate(
    'controller',
    'App\Http\Controllers\OrderController',
    baseDir: $sandboxDir,
);
printf('  فایل: %s%s', $controllerPath, PHP_EOL);

$firstLines = array_slice(explode("\n", (string) file_get_contents($controllerPath)), 0, 14);
echo implode("\n", $firstLines) . "\n  ...";

echo PHP_EOL . PHP_EOL . '== 4) جایگزینی ناقص = خطای صریح ==' . PHP_EOL;

try {
    // قالب enum فقط {{namespace}}/{{class}} دارد — قصدی چیز ناقص نمی‌فرستیم؛
    // برای نمایش خطا، مستقیماً render با متغیر ناقص صدا می‌زنیم:
    $forge->render('service', ['namespace' => 'App\\Services']);
} catch (InvalidArgumentException $e) {
    echo '  ' . $e->getMessage() . PHP_EOL;
}

echo PHP_EOL . 'CLI واقعی (با خط فرمان امتحان کن):' . PHP_EOL;
echo '  php bin/make.php make:enum App\\Enums\\UserStatus' . PHP_EOL;
