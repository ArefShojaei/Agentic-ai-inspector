<?php

declare(strict_types=1);

namespace Cores\Template;

/**
 * Engine — رندر با محدوده‌ای امن از متغیرها + @include بازگشتی.
 *
 * نکتهٔ امنیتی مهم: extract() فقط با EXTR_SKIP و روی دادهٔ
 * «همان قالب» — هرگز $GLOBALS یا متغیرهای محیطی.
 */
final class Engine
{
    private const int MAX_INCLUDE_DEPTH = 8;

    private int $depth = 0;

    public function __construct(
        private readonly Compiler $compiler,
    ) {
    }

    /**
     * @param array<string,mixed> $data متغیرهایی که در قالب دیده می‌شوند
     */
    public function render(string $template, array $data = []): string
    {
        if ($this->depth > self::MAX_INCLUDE_DEPTH) {
            throw new \RuntimeException("عمق @include بیش از حد (چرخه در viewها؟): {$template}");
        }

        $compiled = $this->compiler->compile($template);

        // فساد engine را داخل قالب در دسترس قرار بده (فقط برای @include)
        $data['__engine'] = $this;

        extract($data, EXTR_SKIP);   // EXTR_SKIP: بدون بازنویسی نمادهای موجود

        $this->depth++;

        ob_start();

        try {
            include $compiled;        // شامل کد کامپایل‌شدهٔ PHP
        } finally {
            $this->depth--;
        }

        return (string) ob_get_clean();
    }

    /**
     * فراخوانی از داخل قالب کامپایل‌شده با @include(...)
     * @param array<string,mixed> $data متغیرهای به‌ارث‌رسیده + اضافی
     */
    public function renderInclude(string $template, array $data): string
    {
        return $this->render($template, $data);
    }
}
