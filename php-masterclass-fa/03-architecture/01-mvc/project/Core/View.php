<?php

declare(strict_types=1);

/**
 * موتور View — فایل‌های قالب (.phtml) را با داده رندر می‌کند.
 * متد e() همان htmlspecialchars است؛ تنها راه فرار دادن خروجی در قالب‌ها.
 */
final class View
{
    public function __construct(
        private readonly string $baseDir,
    ) {
    }

    /** فرار دادن داده‌ی کاربر قبل از چاپ — خط اول دفاع در برابر XSS */
    public static function e(null|string|int|float $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }

    /**
     * یک قالب را داخل layout می‌ریزد و HTML نهایی را برمی‌گرداند.
     *
     * @param array<string, mixed> $data متغیرهایی که در قالب قابل دسترسی‌اند
     */
    public function render(string $template, array $data = []): string
    {
        $content = $this->renderPartial($template, $data);

        return $this->renderPartial('layout', ['content' => $content, 'title' => $data['title'] ?? 'فروشگاه کتاب']);
    }

    /** @param array<string, mixed> $data */
    private function renderPartial(string $template, array $data): string
    {
        $file = $this->baseDir . '/' . $template . '.phtml';

        if (!is_file($file)) {
            throw new RuntimeException("قالب پیدا نشد: {$file}");
        }

        // داده‌ی خارج از renderPartial دسترسی قالب نباشد
        extract($data, EXTR_SKIP);

        ob_start();
        require $file;

        return (string) ob_get_clean();
    }
}
