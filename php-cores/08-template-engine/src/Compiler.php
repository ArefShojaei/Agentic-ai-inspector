<?php

declare(strict_types=1);

namespace Cores\Template;

/**
 * Compiler — قالب Blade-مانند را به کد PHP کامپایل می‌کند.
 *
 * خط‌های کامپایل:
 *   {{ $x }}      →  <?= htmlspecialchars($x) ?>      (فرار امن)
 *   {!! $x !!}    →  <?= $x ?>                       (خروج خام — خطر XSS)
 *   @if(...)     →  <?php if (...): ?>
 *   @elseif       →  <?php elseif (...): ?>
 *   @else        →  <?php else: ?>
 *   @endif       →  <?php endif; ?>
 *   @foreach     →  <?php foreach (...): ?>
 *   @endforeach  →  <?php endforeach; ?>
 *   @include('v')→  رندر بازگشتی view دیگر
 */
final class Compiler
{
    public function __construct(
        private readonly string $viewsPath,
        private readonly string $cachePath,
    ) {
    }

    /** کامپایل + کش بر مبنای mtime قالب — همان ایدهٔ Blade */
    public function compile(string $template): string
    {
        // نام‌گذاری نقطه‌ای مثل لاراول: partials.footer → partials/footer
        $normalized  = str_replace('.', '/', $template);
        $sourceFile  = $this->viewsPath . '/' . $normalized . '.blade.php';

        if (!is_file($sourceFile)) {
            throw new \RuntimeException("قالب پیدا نشد: {$template}");
        }

        $cachedFile = $this->cachePath . '/' . str_replace('/', '_', $normalized) . '.php';

        // کش هنوز معتبر است؟ (قالب عوض نشده)
        if (is_file($cachedFile)
            && filemtime($cachedFile) >= filemtime($sourceFile)) {
            return $cachedFile;
        }

        $raw      = (string) file_get_contents($sourceFile);
        $compiled = $this->compileString($raw, $template);

        file_put_contents($cachedFile, $compiled);

        return $cachedFile;
    }

    /**
     * ترتیب مهم است: اول خروجی‌ها، بعد directiveها؛
     * در غیر این صورت @if داخل رشته‌ها خراب می‌شود.
     */
    private function compileString(string $raw, string $currentTemplate): string
    {
        // ۰) کامنت‌های Blade {{-- ... --}} — قبل از همه حذف می‌شوند
        $raw = preg_replace('/\{\{--.*?--\}\}/s', '', (string) $raw);

        // ۱) خروجی خام {!! !!} — بدون فرار، فقط وقتی که خودت HTML می‌سازی
        $raw = preg_replace_callback(
            '/\{!!\s*(.+?)\s*\!!\}/s',
            fn (array $m): string => '<?= ' . $m[1] . ' ?>',
            $raw,
        );

        // ۲) خروجی امن {{ }} — همیشه htmlspecialchars با ENT_QUOTES
        $raw = preg_replace_callback(
            '/\{\{\s*(.+?)\s*\}\}/s',
            fn (array $m): string => '<?= htmlspecialchars((string)(' . $m[1] . '), ENT_QUOTES, \'UTF-8\', true) ?>',
            $raw,
        );

        // ۳) @include('name') یا @include('name', ['k' => v])
        //    → رندر بازگشتی از طریق $__engine (در Engine ساخته می‌شود)
        $raw = preg_replace_callback(
            '/@include\s*\(\s*[\'"]([^\'"]+)[\'"]\s*(?:,\s*(\[.*?\]))?\s*\)/s',
            function (array $m): string {
                $template = $m[1];
                $extra    = $m[2] ?? '[]';

                return '<?= $__engine->renderInclude(' . var_export($template, true)
                    . ', array_merge(get_defined_vars(), ' . $extra . ') ?>';
            },
            $raw,
        );

        // ۴) ساختارهای کنترلی — الگوی endif/endforeach لازم است
        $directives = [
            '/@if\s*\((.+?)\)/s'    => '<?php if (\1): ?>',
            '/@elseif\s*\((.+?)\)/s' => '<?php elseif (\1): ?>',
            '/@else\b/'              => '<?php else: ?>',
            '/@endif\b/'             => '<?php endif; ?>',
            '/@foreach\s*\((.+?)\)/s' => '<?php foreach (\1): ?>',
            '/@endforeach\b/'         => '<?php endforeach; ?>',
        ];

        foreach ($directives as $pattern => $replacement) {
            $raw = preg_replace($pattern, $replacement, $raw);
        }

        return $raw;
    }

    /** مسیر قالب‌ها (برای دیباگ) */
    public function viewsPath(): string
    {
        return $this->viewsPath;
    }
}
