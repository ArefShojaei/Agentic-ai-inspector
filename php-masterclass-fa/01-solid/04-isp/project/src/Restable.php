<?php

declare(strict_types=1);

/** رابط ریز: هر که می‌تواند مرخصی بگیرد (موجودات زنده‌ی سازمان!) */
interface Restable
{
    /** @param int<1,max> $days */
    public function requestVacation(int $days): string;

    public function remainingVacationDays(): int;
}
