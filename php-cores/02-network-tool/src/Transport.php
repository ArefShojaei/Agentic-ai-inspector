<?php

declare(strict_types=1);

namespace Cores\Network;

/**
 * لایهٔ انتزاعی «وسیلهٔ حمل» — هر پیاده‌سازی (curl / fake / log)
 * همین قرارداد را ارضا می‌کند.
 *
 * Separation of Concerns: منطق رکلاینت (Retry، Header، ...)
 * هیچ اطلاعی از curl یا سوکت ندارد.
 */
interface Transport
{
    /**
     * @param array{headers?: array<string,string>, timeout?: int, body?: string} $options
     * @return array{status: int, body: string, headers: array<string,string>}
     */
    public function request(string $method, string $url, array $options): array;
}
