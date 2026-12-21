<?php

// User model: all user queries live here (prepared statements only).
// مدل کاربر: همه کوئری‌های کاربر اینجاست (فقط prepared statement).

declare(strict_types=1);

namespace Api\Models;

use Api\Core\Database;
use PDO;

final class User
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM users WHERE id = ?');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    // Insert a new user with a bcrypt-hashed password
    // درج کاربر جدید با رمز هش‌شده با bcrypt
    public static function create(string $name, string $email, string $password): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)');
        $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT)]);

        $user = self::findById((int) $pdo->lastInsertId());
        assert($user !== null); // the row we just inserted must exist / رکوردی که درج کردیم باید موجود باشد

        return $user;
    }
}
