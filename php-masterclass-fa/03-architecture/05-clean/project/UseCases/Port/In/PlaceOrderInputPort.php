<?php

declare(strict_types=1);

namespace Shop\UseCases\Port\In;

use Shop\UseCases\PlaceOrderCommand;
use Shop\UseCases\PlaceOrderResult;

/**
 * پورت ورودی (Input Port) — مرز ورودی UseCase «ثبت سفارش».
 * آداپتورهای ورودی (وب، CLI، job صف) فقط با این قرارداد حرف می‌زنند،
 * نه با کلاس concrete؛ این همان Boundary است که Uncle Bob می‌گوید.
 */
interface PlaceOrderInputPort
{
    public function handle(PlaceOrderCommand $command): PlaceOrderResult;
}
