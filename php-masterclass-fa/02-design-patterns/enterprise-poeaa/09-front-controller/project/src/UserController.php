<?php

declare(strict_types=1);

/** کنترلر کاربران (با دیتای درون‌حافظه) */
final class UserController
{
    /** @var array<int, string> کاربران نمونه */
    private const USERS = [1 => 'سارا محمدی', 2 => 'رضا کریمی', 3 => 'مینا تهرانی'];

    public function show(string $id): Response
    {
        $userId = (int) $id;
        $name = self::USERS[$userId] ?? null;
        if ($name === null) {
            return new Response("کاربر {$userId} پیدا نشد.", 404);
        }

        return new Response("پروفایل کاربر {$userId}: {$name}");
    }
}
