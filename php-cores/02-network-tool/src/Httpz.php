<?php

declare(strict_types=1);

namespace Cores\Network;

/**
 * Httpz — کلاینت HTTP «فلوئنت» به سبک فساد Http لاراول:
 *
 *   Httpz::make()->withToken($jwt)->timeout(5)
 *       ->retry(3, 200)      // با backoff
 *       ->post('https://api.example.ir/orders', [...]);
 *
 * طراحی: هر متد with* یک clone نامتغیر برمی‌گرداند
 * (Immutable Builder) — مثل Illuminate\Http\Client\PendingRequest.
 */
final class Httpz
{
    private Transport $transport;

    /** @var array<string,string> */
    private array $headers = [];

    private int $timeout = 10;
    private int $retries = 0;
    private int $retryDelayMs = 500;
    private bool $throw = false;

    public function __construct(?Transport $transport = null)
    {
        $this->transport = $transport ?? new CurlTransport();
    }

    /** سازندهٔ استاتیک — Httpz::make() */
    public static function make(?Transport $transport = null): self
    {
        return new self($transport);
    }

    // ---------- Fluent configuration (immutable clones) ----------

    public function withHeader(string $name, string $value): self
    {
        $clone                   = clone $this;
        $clone->headers[$name]   = $value;

        return $clone;
    }

    public function withToken(string $token): self
    {
        return $this->withHeader('Authorization', 'Bearer ' . $token);
    }

    public function timeout(int $seconds): self
    {
        $clone           = clone $this;
        $clone->timeout = $seconds;

        return $clone;
    }

    /** retry(times, delayMs) — تلاش مجدد با تأخیرِ خطی */
    public function retry(int $times, int $delayMs = 500): self
    {
        $clone                 = clone $this;
        $clone->retries        = max(0, $times);
        $clone->retryDelayMs   = $delayMs;

        return $clone;
    }

    /** در صورت خطا (۵xx یا خطای شبکه) Exception پرت کن — مثل ->throw() */
    public function throwing(): self
    {
        $clone         = clone $this;
        $clone->throw  = true;

        return $clone;
    }

    // ---------- HTTP verbs ----------

    public function get(string $url, array $query = []): Response
    {
        if ($query !== []) {
            $url .= (str_contains($url, '?') ? '&' : '?') . http_build_query($query);
        }

        return $this->send('GET', $url, null);
    }

    public function post(string $url, array $data = []): Response
    {
        return $this->sendJson('POST', $url, $data);
    }

    public function put(string $url, array $data = []): Response
    {
        return $this->sendJson('PUT', $url, $data);
    }

    public function delete(string $url): Response
    {
        return $this->send('DELETE', $url, null);
    }

    // ---------- internals ----------

    private function sendJson(string $method, string $url, array $data): Response
    {
        return $this->send(
            $method,
            $url,
            json_encode($data, JSON_UNESCAPED_UNICODE),
        );
    }

    private function send(string $method, string $url, ?string $body): Response
    {
        $attempts = $this->retries + 1;
        $lastResponse = null;

        for ($i = 0; $i < $attempts; $i++) {
            $raw = $this->transport->request($method, $url, [
                'headers' => $this->headers + ['Content-Type' => 'application/json'],
                'timeout' => $this->timeout,
                'body'    => $body,
            ]);

            $response = new Response($raw['status'], $raw['body'], $raw['headers']);
            $lastResponse = $response;

            // موفق بود؟ یا خطای ۵xx نیست که قابل تلاش مجدد باشد؟
            $retryable = $response->status() >= 500;
            if ($response->ok() || !$retryable) {
                return $response;
            }

            if ($i < $attempts - 1) {
                usleep($this->retryDelayMs * 1000); // backoff خطی
            }
        }

        if ($this->throw && $lastResponse !== null && $lastResponse->failed()) {
            // RequestException لاراولی — اینجا ساده نگه داشتیم
            throw new \RuntimeException(
                sprintf('HTTP %d برای %s %s', $lastResponse->status(), $method, $url)
            );
        }

        return $lastResponse;
    }
}
