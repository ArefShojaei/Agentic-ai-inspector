<?php

declare(strict_types=1);

/**
 * Value Holder — نوع دوم Lazy Load.
 * نگه‌دارنده‌ای عمومی که مقدار را با اولین get از «لودر» می‌گیرد و همان را نگه می‌دارد.
 */
final class ValueHolder
{
    private mixed $value = null;
    private bool $loaded = false;

    public function __construct(
        private readonly Closure $loader,
    ) {
    }

    public function get(): mixed
    {
        if (!$this->loaded) {
            $this->value = ($this->loader)();
            $this->loaded = true;
        }

        return $this->value;
    }

    public function isLoaded(): bool
    {
        return $this->loaded;
    }
}
