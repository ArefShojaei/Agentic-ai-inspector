<?php

declare(strict_types=1);

/**
 * پیاده‌سازی درون‌حافظه‌ای Repository — مناسب تست‌های واحد.
 * هیچ دیتابیس واقعی‌ای در کار نیست؛ فقط آرایه. برای همین تست‌ها سریع‌اند.
 */
final class InMemoryUserRepository implements UserRepositoryInterface
{
    /** @var array<int, User> */
    private array $users = [];

    private int $nextId = 1;

    public function save(User $user): void
    {
        if ($user->id() === null) {
            $user->assignId($this->nextId++);
        }
        $this->users[$user->id()] = $user;
    }

    public function findById(int $id): ?User
    {
        return $this->users[$id] ?? null;
    }

    public function findByEmail(string $email): ?User
    {
        foreach ($this->users as $user) {
            if ($user->email() === $email) {
                return $user;
            }
        }

        return null;
    }

    public function findAll(): array
    {
        return array_values($this->users);
    }

    public function delete(int $id): void
    {
        unset($this->users[$id]);
    }
}
