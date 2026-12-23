<?php

declare(strict_types=1);

namespace Cores\Network;

/**
 * Response نامتغیر — مثل Laravel\Http\Client\Response
 * تنها یک «عکس از پاسخ» است؛ با HTTP nothing else changes.
 */
final readonly class Response
{
    public function __construct(
        public int $status,
        public string $body,
        public array $headers = [],
    ) {
    }

    public function ok(): bool
    {
        return $this->status >= 200 && $this->status < 300;
    }

    public function failed(): bool
    {
        return !$this->ok();
    }

    public function status(): int
    {
        return $this->status;
    }

    public function body(): string
    {
        return $this->body;
    }

    /** جیسونِ پاسخ — null اگر بدنه JSON معتبر نباشد */
    public function json(): mixed
    {
        return json_decode($this->body, true);
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }

    /** فقط برای دیباگ — در لاگِ تولید echo نکن */
    public function __toString(): string
    {
        return sprintf('[%d] %s', $this->status, $this->body);
    }
}
