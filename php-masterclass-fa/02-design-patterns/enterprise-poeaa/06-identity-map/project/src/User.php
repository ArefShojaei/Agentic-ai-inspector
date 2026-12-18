<?php

declare(strict_types=1);

/** موجودیت کاربر */
final class User
{
    private ?int $id;

    public function __construct(
        private string $name,
        private string $email,
        private bool $isAdmin = false,
        ?int $id = null,
    ) {
        $this->id = $id;
    }

    public static function reconstitute(int $id, string $name, string $email, bool $isAdmin): self
    {
        return new self($name, $email, $isAdmin, $id);
    }

    public function rename(string $name): void
    {
        $this->name = $name;
    }

    public function promoteToAdmin(): void
    {
        $this->isAdmin = true;
    }

    public function id(): ?int
    {
        return $this->id;
    }

    public function name(): string
    {
        return $this->name;
    }

    public function email(): string
    {
        return $this->email;
    }

    public function isAdmin(): bool
    {
        return $this->isAdmin;
    }
}
