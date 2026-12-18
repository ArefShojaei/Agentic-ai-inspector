<?php

declare(strict_types=1);

/** پاسخ ساده: متن و کد وضعیت HTTP */
final class Response
{
    public function __construct(
        public readonly string $body,
        public readonly int $status = 200,
    ) {
    }
}
