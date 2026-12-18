<?php

declare(strict_types=1);

/** رابط ریز: هر که در سازمان «کار» انجام می‌دهد */
interface Workable
{
    public function performTask(string $task, int $hours): string;
}
