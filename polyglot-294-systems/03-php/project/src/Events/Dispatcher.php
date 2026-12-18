<?php

declare(strict_types=1);

namespace Mini\Events;

/**
 * Event System (#11) + Event Dispatcher (#12) + Observer (#13) + wildcard + audit (#238)
 */
final class Dispatcher
{
    /** @var array<string, callable[]> */
    private array $listeners = [];
    /** @var array<string, callable[]> */
    private array $wildcards = [];
    /** @var array<int, array{0: string, 1: string}> */
    private array $audit = [];

    public function listen(string $event, callable $listener): static
    {
        $this->listeners[$event][] = $listener;
        return $this;
    }

    public function listenWildcard(string $pattern, callable $listener): static
    {
        $this->wildcards[$pattern][] = $listener;
        return $this;
    }

    public function dispatch(string $event, array $payload = []): void
    {
        $this->audit[] = [$event, date('c')];
        foreach ($this->listeners[$event] ?? [] as $listener) {
            $listener($payload);
        }
        foreach ($this->wildcards as $pattern => $listeners) {
            if (str_ends_with($pattern, '.*')
                && str_starts_with($event, substr($pattern, 0, -1))) {
                foreach ($listeners as $listener) {
                    $listener($payload);
                }
            }
        }
    }

    /** @return array<int, array{0: string, 1: string}> */
    public function history(): array
    {
        return $this->audit;
    }
}
