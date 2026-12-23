<?php

declare(strict_types=1);

namespace Cores\Generator;

/**
 * Forge — تولیدکنندهٔ کد از قالب (stub)، همان کاری که
 * `artisan make:class` / `make:controller` انجام می‌دهد.
 *
 * چرخهٔ کار:
 *   stub (متن با {{placeholder}}) → جایگزینی → نوشتن فایل در مسیر PSR-4
 */
final class Forge
{
    /**
     * @param string $stubPath مسیر پوشهٔ قالب‌ها
     */
    public function __construct(
        private readonly string $stubPath,
    ) {
    }

    /**
     * @param array<string,string> $vars متغیرهای قالب
     */
    public function render(string $stub, array $vars): string
    {
        $content = (string) file_get_contents($this->stubPath . '/' . $stub . '.stub');

        // برای هر متغیر: {{class}} → مقدار
        foreach ($vars as $key => $value) {
            $content = str_replace('{{' . $key . '}}', $value, $content);
        }

        // هر placeholder دست‌نخورده باقی‌ماند؟ خطای صریح بده
        if (preg_match('/\{\{(\w+)\}\}/', $content, $m) === 1) {
            throw new \InvalidArgumentException(
                "متغیر «{$m[1]}» در قالب {$stub} مقدار نگرفته است"
            );
        }

        return $content;
    }

    /**
     * ساخت namespace + مسیر فایل بر پایهٔ قاعدهٔ PSR-4:
     * App\Services\Payment → app/Services/Payment.php
     */
    public function pathFor(string $fqcn, string $rootNamespace = 'App', string $baseDir = 'app'): array
    {
        $relative  = str_replace($rootNamespace . '\\', '', $fqcn);
        $path      = $baseDir . '/' . str_replace('\\', '/', $relative) . '.php';

        return [$relative, $path];
    }

    /**
     * رندر + نوشتن فایل (ایجاد پوشه‌ها در صورت نیاز)
     */
    public function generate(string $stub, string $fqcn, string $baseDir = 'app', string $rootNamespace = 'App'): string
    {
        [$relative, $path] = $this->pathFor($fqcn, $rootNamespace, $baseDir);

        // نرمال‌سازی به مسیر با اسلش تا dirname/basename در همهٔ OSها درست کار کنند
        $relativeSlashes = str_replace('\\', '/', $relative);
        $directory       = dirname($relativeSlashes);

        $namespace = $directory === '.'
            ? $rootNamespace                                       // ریشهٔ namespace — بدون پسوند
            : $rootNamespace . '\\' . str_replace('/', '\\', $directory);

        $class = basename($relativeSlashes);

        $content = $this->render($stub, [
            'namespace' => $namespace,
            'class'      => $class,
        ]);

        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        if (file_exists($path)) {
            throw new \RuntimeException("فایل از قبل موجود است: {$path}");
        }

        file_put_contents($path, $content);

        return $path;
    }
}
