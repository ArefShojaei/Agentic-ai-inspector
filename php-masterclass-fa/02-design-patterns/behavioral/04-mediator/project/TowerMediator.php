<?php

declare(strict_types=1);

/** قرارداد میانجی برج مراقبت: هواپیما فقط از این طریق درخواست می‌دهد */
interface TowerMediator
{
    public function requestTakeoff(Airplane $plane): void;
    public function requestLanding(Airplane $plane): void;
}
