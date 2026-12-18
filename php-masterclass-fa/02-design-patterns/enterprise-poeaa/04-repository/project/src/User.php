<?php

declare(strict_types=1);

/** موجودیت خالص کاربر — هیچ چیز از ذخیره‌سازی نمی‌داند */
final class User
{
    private ?int $id;
    private string $name;

    public function __construct(
        string $name,
        private string $email,
        private bool $isAdmin = false,
        ?int $id = null, // id فقط هنگام بازسازی از دیتابیس ست می‌شود
    ) {
        $this->name = $name;
        $this->id = $id;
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

    public function id(): ?int
    {
        return $this->id;
    }

    public function assignId(int $id): void
    {
        $this->id ??= $id;
    }
}
