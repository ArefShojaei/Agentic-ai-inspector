<?php

declare(strict_types=1);

namespace Mini\Http;

/**
 * Context — آبجکت مشترکی که از middlewareها تا controller می‌رسد (#6 Controller System)
 * (همان الگویی که در مثال ۱۵ دیدیم: by-handle پاس می‌شود تا همه یک نسخه ببینند)
 */
final class Context
{
    public ?array $user = null;

    public function __construct(
        public readonly Request $request,
        public readonly Response $response,
        public readonly \Mini\Core\Application $app,
    ) {}

    public function userId(): int
    {
        return (int) ($this->user['id'] ?? 0);
    }
}
