<?php

declare(strict_types=1);

require_once __DIR__ . '/Bird.php';

/**
 * پنگوئن: پرنده است اما پرواز نمی‌کند.
 * برای رضایت کامپایلر، متد fly را «به‌زور» پیاده می‌کند و می‌شکند.
 * این دقیقاً همان لحظه‌ای است که LSP نقض می‌شود.
 */
final class Penguin extends Bird
{
    public function eat(): string
    {
        return "{$this->name} ماهی شکار می‌کند";
    }

    public function fly(): string
    {
        // فرزند، انتظارِ ایجادشده توسط والد را نقض می‌کند
        throw new LogicException("{$this->name} پنگوئن است و نمی‌تواند پرواز کند!");
    }
}
