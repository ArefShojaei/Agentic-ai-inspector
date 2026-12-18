<?php

declare(strict_types=1);

/** رابط ریز: هر که کار می‌کند */
interface Workable
{
    public function work(int $hours): string;
}
