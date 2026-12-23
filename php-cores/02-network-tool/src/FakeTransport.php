<?php

declare(strict_types=1);

namespace Cores\Network;

/**
 * FakeTransport — پاسخ‌های ساختگی، دقیقاً کاری که
 * Laravel\Http\Testing\ConnectionDoes کار می‌کند (Http::fake()).
 *
 * تست‌های unit نباید به اینترنت وابسته باشند؛ هرگز.
 */
final class FakeTransport implements Transport
{
    /** @var array<int, array{method: string, pattern: string, status: int, body: string}> */
    private array $stubs = [];

    /** @var array<int, array{method: string, url: string}> ثبت تمام درخواست‌های ارسال‌شده */
    private array $sent = [];

    public function stub(string $method, string $urlPattern, int $status = 200, string|array $body = ''): void
    {
        $this->stubs[] = [
            'method'  => strtoupper($method),
            'pattern' => '#' . str_replace('\*', '.*', preg_quote($urlPattern, '#')) . '#',
            'status'  => $status,
            'body'    => is_array($body) ? json_encode($body, JSON_UNESCAPED_UNICODE) : $body,
        ];
    }

    public function request(string $method, string $url, array $options): array
    {
        $method = strtoupper($method);

        // ثبت برای assertSent — پادپترن Laravel
        $this->sent[] = ['method' => $method, 'url' => $url];

        foreach ($this->stubs as $stub) {
            $methodMatches = $stub['method'] === $method || $stub['method'] === '*';
            if ($methodMatches && preg_match($stub['pattern'], $url) === 1) {
                return ['status' => $stub['status'], 'body' => $stub['body'], 'headers' => []];
            }
        }

        return [
            'status'  => 404,
            'body'    => json_encode(['error' => 'no stub registered for this request']),
            'headers' => [],
        ];
    }

    /** آیا درخواستی با این الگو فرستاده شد؟ (Http::assertSent) */
    public function assertSent(string $method, string $urlPattern): bool
    {
        $pattern = '#' . str_replace('\*', '.*', preg_quote($urlPattern, '#')) . '#';

        foreach ($this->sent as $entry) {
            if ($entry['method'] === strtoupper($method)
                && preg_match($pattern, $entry['url']) === 1) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, array{method: string, url: string}> */
    public function sentRequests(): array
    {
        return $this->sent;
    }
}
