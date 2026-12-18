<?php

/**
 * ماژول کاربران (Users) — الگوی Repository + Service
 * ------------------------------------------------------
 * سه لایه‌ی جداسازی مسئولیت (نمونه‌ی واقعی SRP):
 *
 *   UserProfileRepository → فقط SQL (دسترسی به داده)
 *   ProfileService        → فقط منطق کسب‌وکار (ولیدیشن، قوانین)
 *   Controller (در دمو)   → فقط HTTP (فراخوانی سرویس)
 *
 * چرا Repository وقتی Model داریم؟
 *   Model (Active Record) برای CRUD ساده خوب است؛
 *   ولی Repository: تست‌پذیر (interface را mock کن)،
 *   قابل تعویض (SQLite → MongoDB بدون تغییر سرویس) و مرز واضح دارد.
 *
 * موجودیت‌های این ماژول: Profile, Account, Follow
 */

declare(strict_types=1);

namespace App\Users;

use App\Core\Exceptions\NotFoundException;
use App\Core\Exceptions\ValidationException;
use App\Database\Connection;

/** پیاده‌سازی SQLite/SQL پروفایل */
final class UserProfileRepository implements ProfileRepositoryInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function findProfile(int $userId): ?array
    {
        return $this->connection->selectOne(
            'SELECT id, name, email, bio, avatar, website, created_at
             FROM users WHERE id = ?',
            [$userId]
        );
    }

    public function saveProfile(int $userId, array $data): void
    {
        $this->connection->execute(
            'UPDATE users SET bio = ?, avatar = ?, website = ?, updated_at = datetime(\'now\')
             WHERE id = ?',
            [$data['bio'] ?? null, $data['avatar'] ?? null, $data['website'] ?? null, $userId]
        );
    }

    public function updateEmail(int $userId, string $email): void
    {
        $this->connection->execute(
            'UPDATE users SET email = ?, updated_at = datetime(\'now\') WHERE id = ?',
            [$email, $userId]
        );
    }
}
