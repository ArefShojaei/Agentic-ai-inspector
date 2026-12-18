<?php

declare(strict_types=1);

/** رابط ریز: هر که مستحق حقوق ماهانه است */
interface Salarable
{
    public function monthlySalary(): float;
}
