<?php

declare(strict_types=1);

/** پاسخ خروجی با کد وضعیت HTTP */
final class Response
{
    public function __construct(
        public readonly int $status,
        public readonly string $body,
    ) {
    }

    public function __toString(): string
    {
        return "HTTP {$this->status} | {$this->body}";
    }

    public static function json(int $status, string $body): self
    {
        return new self($status, $body);
    }
}
