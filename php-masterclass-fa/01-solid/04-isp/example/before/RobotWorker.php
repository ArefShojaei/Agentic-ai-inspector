<?php

declare(strict_types=1);

require_once __DIR__ . '/Worker.php';

/**
 * ربات: مجبور است متدهای بی‌معنایش را هم «به‌زور» پیاده کند —
 * رباتِ مرخصی‌گیر، نقطه‌ی کمدیِ نقض ISP است.
 */
final class RobotWorker implements Worker
{
    public function __construct(private readonly string $model)
    {
    }

    public function work(int $hours): string
    {
        return "ربات {$this->model} {$hours} ساعت بدون خستکاری کار کرد";
    }

    public function getSalary(): float
    {
        throw new BadMethodCallException('ربات حقوق نمی‌گیرد؛ فقط شارژ!');
    }

    public function takeVacation(int $days): string
    {
        throw new BadMethodCallException('ربات مرخصی نمی‌گیرد؛ تعطیلات یعنی نگهداری!');
    }

    public function signContract(string $documentTitle): string
    {
        return "ربات {$this->model} قرارداد «{$documentTitle}» را دیجیتالی امضا کرد";
    }
}
