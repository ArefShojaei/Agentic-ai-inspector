<?php

/**
 * احراز هویت (Authentication Manager)
 * ---------------------------------------
 * «تو کیستی؟» — دو Guard (محافظ) برای دو سناریو:
 *
 *   SessionGuard → برای وب‌سایت‌ها (لاگین با کوکی سشن)
 *   JwtGuard     → برای APIها (توکن در هدر Authorization)
 *
 * AuthService منطق مشترک (register/login/logout) را نگه می‌دارد و
 * بسته به شرایط، از Guard مناسب می‌پرسد: «کاربر فعلی کیست؟»
 *
 * نکته‌ی SOLID:
 *   GuardInterface را ببین: افزودن OAuth2/Guard جدید فقط یک کلاس است؛
 *   AuthService و کنترلرها حتی نمی‌فهمند (LSP).
 */

declare(strict_types=1);

namespace App\Auth;

use App\Core\Application;
use App\Core\Exceptions\AuthenticationException;
use App\Utils\Logger\Logger;

/**
 * مخزن کاربران برای احراز هویت (این ماژول فقط امنیت را می‌شناسد؛
 * ماژول Users عملیات کامل پروفایل را دارد).
 */
final class UserRepository
{
    public function __construct(
        private readonly \App\Database\Connection $connection,
    ) {
    }

    public function findById(int $id): ?array
    {
        return $this->connection->selectOne('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function findByEmail(string $email): ?array
    {
        return $this->connection->selectOne('SELECT * FROM users WHERE email = ?', [$email]);
    }

    public function create(string $name, string $email, string $passwordHash, string $role = 'member'): int
    {
        $this->connection->execute(
            'INSERT INTO users (name, email, password, role, created_at, updated_at)
             VALUES (?, ?, ?, ?, datetime(\'now\'), datetime(\'now\'))',
            [$name, $email, $passwordHash, $role]
        );
        return $this->connection->lastInsertId();
    }

    public function updatePassword(int $id, string $hash): void
    {
        $this->connection->execute(
            'UPDATE users SET password = ?, updated_at = datetime(\'now\') WHERE id = ?',
            [$hash, $id]
        );
    }
}
