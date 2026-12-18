<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';
require_once __DIR__ . '/ContractSignable.php';

/**
 * ربات: فقط نقش‌هایی را می‌پذیرد که واقعاً دارد.
 * نه حقوق دارد نه مرخصی — پس هیچ‌کدام را هم پیاده نمی‌کند؛ نه به‌زور، نه دروغ.
 */
final class RobotWorker implements Workable, ContractSignable
{
    public function __construct(private readonly string $model)
    {
    }

    public function work(int $hours): string
    {
        return "ربات {$this->model} {$hours} ساعت بدون خستکاری کار کرد";
    }

    public function signContract(string $documentTitle): string
    {
        return "ربات {$this->model} قرارداد «{$documentTitle}» را دیجیتالی امضا کرد";
    }
}
