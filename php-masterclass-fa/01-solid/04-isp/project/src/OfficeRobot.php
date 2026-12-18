<?php

declare(strict_types=1);

require_once __DIR__ . '/Workable.php';

/**
 * ربات اداری: فقط کار می‌کند.
 * نه حقوق، نه مرخصی، نه داوطلبی — یک رابطِ تنها، یک مسئولیتِ تنها.
 */
final class OfficeRobot implements Workable
{
    public function __construct(private readonly string $model)
    {
    }

    public function name(): string
    {
        return $this->model;
    }

    public function performTask(string $task, int $hours): string
    {
        return "ربات {$this->model} «{$task}» را در {$hours} ساعت خودکار کرد";
    }
}
