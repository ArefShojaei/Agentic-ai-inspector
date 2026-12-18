<?php

declare(strict_types=1);

/**
 * قرارداد هر حلقه از زنجیره (میدلور).
 * هر میدلور یا خودش Response می‌سازد (می‌ایستد)
 * یا درخواست را به حلقه‌ی بعدی می‌سپارد.
 */
interface Middleware
{
    public function handle(Request $request): Response;
}
