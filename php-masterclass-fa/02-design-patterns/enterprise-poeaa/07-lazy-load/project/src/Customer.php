<?php

declare(strict_types=1);

/** مشتری واقعی (سبک) */
final class Customer implements CustomerView
{
    public function __construct(
        public readonly int $id,
        private readonly string $name,
        private readonly string $email,
    ) {
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }
}
