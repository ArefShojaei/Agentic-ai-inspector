<?php

declare(strict_types=1);

namespace Cores\Architecture;

/**
 * Request — پوشش تایپ‌دار روی ورودی (immutable).
 * در برنامهٔ واقعی از superglobals پر می‌شود؛ اینجا برای
 * شبیه‌سازی دستی ساخته می‌شود تا تست بدون وب‌سرور ممکن باشد.
 */
final class Request
{
    /**
     * @param array<string,mixed> $query   ← $_GET
     * @param array<string,mixed> $payload ← body json/post
     */
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query = [],
        public readonly array $payload = [],
    ) {
    }

    public static function create(
        string $method,
        string $path,
        array $query = [],
        array $payload = [],
    ): self {
        return new self(strtoupper($method), $path, $query, $payload);
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $this->payload[$key] ?? $this->query[$key] ?? $default;
    }
}

/**
 * Response — خروجی تایپ‌دار + سازنده‌های نام‌دار
 * (مثل Response::json() / Response::text() لاراول).
 */
final class Response
{
    private function __construct(
        public readonly int $status,
        public readonly string $body,
        public readonly array $headers = [],
    ) {
    }

    public static function text(string $body, int $status = 200): self
    {
        return new self($status, $body, ['Content-Type' => 'text/plain; charset=utf-8']);
    }

    public static function json(mixed $data, int $status = 200): self
    {
        return new self(
            $status,
            json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?: '{}',
            ['Content-Type' => 'application/json'],
        );
    }

    public function withHeader(string $name, string $value): self
    {
        return new self($this->status, $this->body, $this->headers + [$name => $value]);
    }

    public function send(): void
    {
        printf("%s [status=%d]%s", $this->body, $this->status, PHP_EOL);
    }
}
