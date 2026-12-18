<?php

declare(strict_types=1);

/**
 * قرارداد (Interface) دسترسی به مجموعه‌ی کاربران.
 * دامنه و لایه‌ی سرویس فقط همین را می‌شناسند؛ پیاده‌سازی آن هر چه باشد (حافظه، SQL، API).
 */
interface UserRepositoryInterface
{
    public function save(User $user): void;

    public function findById(int $id): ?User;

    public function findByEmail(string $email): ?User;

    /** @return User[] */
    public function findAll(): array;

    public function delete(int $id): void;
}
