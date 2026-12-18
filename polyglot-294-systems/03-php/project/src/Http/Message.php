<?php

declare(strict_types=1);

namespace Mini\Http;

/**
 * Request (#3) و Response (#4) — مدل HTTP مستقل از server (قابل تست در CLI)
 */
final class Request
{
    /** @param array<string, string> $headers کلیدها lowercase */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public array $params = [],          // از Router پر می‌شود
        public array $query = [],
        public array $body = [],
        public array $headers = [],
        public string $ip = '127.0.0.1',
    ) {}

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    public function input(string $key, mixed $fallback = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $fallback;
    }

    /** @param string[] $keys فقط این کلیدها از body */
    public function only(array $keys): array
    {
        return array_intersect_key($this->body, array_flip($keys));
    }

    public function wantsJson(): bool
    {
        return str_contains($this->header('accept') ?? '', 'application/json');
    }

    /** شبیه‌ساز ساخت Request از URL — برای تست/دمو */
    public static function fake(string $method, string $url, array $headers = [], array $body = []): self
    {
        [$path, $qs] = array_pad(explode('?', $url, 2), 2, '');
        $query = [];
        foreach (array_filter(explode('&', $qs)) as $pair) {
            [$k, $v] = array_pad(explode('=', $pair, 2), 2, '');
            $query[urldecode($k)] = urldecode($v);
        }
        $lower = [];
        foreach ($headers as $k => $v) $lower[strtolower($k)] = $v;
        return new self(strtoupper($method), $path, [], $query, $body, $lower);
    }
}

final class Response
{
    private function __construct(
        private int $status = 200,
        private array $headers = [],
        private ?string $body = null,
    ) {}

    public static function make(): self { return new self(); }

    public function status(int $code): self { $this->status = $code; return $this; }
    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;
        return $this;
    }
    public function getStatus(): int { return $this->status; }

    public function json(mixed $data): array
    {
        return $this->finalize(json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        ) ?: '', 'application/json; charset=utf-8');
    }

    public function html(string $content): array
    {
        return $this->finalize($content, 'text/html; charset=utf-8');
    }

    public function text(string $content): array
    {
        return $this->finalize($content, 'text/plain; charset=utf-8');
    }

    public function redirect(string $to, int $code = 302): array
    {
        $this->status = $code;
        $this->headers['location'] = $to;
        return $this->finalize("Redirecting to {$to}", 'text/plain');
    }

    private function finalize(string $body, string $contentType): array
    {
        $this->headers['content-type'] = $contentType;
        return ['status' => $this->status, 'headers' => $this->headers, 'body' => $body];
    }
}
