<?php

declare(strict_types=1);

namespace Mini\Middleware;

use Mini\Http\Context;

/**
 * Middleware System (#5) — Pipeline با الگوی Onion
 */
final class Pipeline
{
    /** @var array<int, callable(Context, callable): mixed> */
    private array $middlewares = [];

    public function use(callable $mw): static
    {
        $this->middlewares[] = $mw;
        return $this;
    }

    public function handle(Context $ctx, callable $core): mixed
    {
        $next = fn (): mixed => $core($ctx);
        foreach (array_reverse($this->middlewares) as $mw) {
            $next = fn (): mixed => $mw($ctx, $next);
        }
        return $next();
    }
}
