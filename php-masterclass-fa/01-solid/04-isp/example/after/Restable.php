<?php

declare(strict_types=1);

/** رابط ریز: هر که می‌تواند مرخصی برود */
interface Restable
{
    public function takeVacation(int $days): string;
}
