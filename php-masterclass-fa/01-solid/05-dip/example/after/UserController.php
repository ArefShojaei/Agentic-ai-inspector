<?php

declare(strict_types=1);

require_once __DIR__ . '/UserRepository.php';

/**
 * کنترلرِ «معکوس‌شده»: نه دیتابیس می‌سازد و نه اسمی از MySQL در آن هست.
 * وابستگی از بیرون تزریق می‌شود (Constructor Injection).
 */
final class UserController
{
    public function __construct(private readonly UserRepository $repository)
    {
    }

    public function showProfile(int $userId): string
    {
        return $this->repository->find($userId);
    }
}
