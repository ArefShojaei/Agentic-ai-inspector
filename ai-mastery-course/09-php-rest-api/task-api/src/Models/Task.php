<?php

// Task model: every task query is scoped to its owner (user_id) by design.
// مدل تسک: همه کوئری‌ها بر اساس طراحی، فقط برای مالک تسک (user_id) اجرا می‌شوند.

declare(strict_types=1);

namespace Api\Models;

use Api\Core\Database;
use PDO;

final class Task
{
    // Build the WHERE clause for "tasks of user X, optionally filtered by status".
    // ساخت شرط WHERE برای «تسک‌های کاربر X، با فیلتر اختیاری وضعیت».
    // Values are always bound as parameters — never inlined into SQL.
    // مقادیر همیشه به‌صورت پارامتر bind می‌شوند — هرگز داخل متن SQL جای نمی‌گیرند.
    /** @return array{0: string, 1: array<int, mixed>} */
    private static function queryForUser(int $userId, ?string $status): array
    {
        $where = 'WHERE user_id = ?';
        $params = [$userId];

        if ($status !== null) {
            $where .= ' AND status = ?';
            $params[] = $status;
        }

        return [$where, $params];
    }

    // Fetch one page of the user's tasks (newest first) plus the total count
    // یک صفحه از تسک‌های کاربر (جدیدترین اول) به‌همراه تعداد کل
    /** @return array{rows: array<int, array<string, mixed>>, total: int} */
    public static function paginate(int $userId, ?string $status, int $page, int $limit): array
    {
        [$where, $params] = self::queryForUser($userId, $status);
        $pdo = Database::pdo();

        $stmt = $pdo->prepare("SELECT COUNT(*) FROM tasks $where");
        $stmt->execute($params);
        $total = (int) $stmt->fetchColumn();

        // LIMIT and OFFSET are bound as SQL integers (PDO::PARAM_INT)
        // مقدارهای LIMIT و OFFSET به‌صورت عدد SQL بایند می‌شوند (PDO::PARAM_INT)
        $stmt = $pdo->prepare("SELECT * FROM tasks $where ORDER BY id DESC LIMIT ? OFFSET ?");
        $stmt->execute([...$params, $limit, ($page - 1) * $limit]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return ['rows' => $rows, 'total' => $total];
    }

    // Owner-scoped fetch: another user's task returns null (= 404)
    // واکشی محدود به مالک: تسک کاربر دیگر null برمی‌گرداند (یعنی 404)
    public static function findByIdForUser(int $id, int $userId): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM tasks WHERE id = ? AND user_id = ?');
        $stmt->execute([$id, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public static function create(int $userId, string $title, string $description, string $status): array
    {
        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'INSERT INTO tasks (user_id, title, description, status) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([$userId, $title, $description, $status]);

        $task = self::findByIdForUser((int) $pdo->lastInsertId(), $userId);
        assert($task !== null);

        return $task;
    }

    // Update only the fields present in $data; always bump updated_at
    // فقط فیلدهای موجود در $data را به‌روز می‌کند؛ updated_at همیشه تازه می‌شود
    /** @param array<string, mixed> $data */
    public static function update(array $task, array $data): array
    {
        $fields = ['title', 'description', 'status'];
        $sets = [];
        $params = [];

        foreach ($fields as $field) {
            if (array_key_exists($field, $data)) {
                $sets[] = "$field = ?";
                $params[] = (string) $data[$field];
            }
        }

        $pdo = Database::pdo();
        $stmt = $pdo->prepare(
            'UPDATE tasks SET ' . implode(', ', $sets) . ", updated_at = datetime('now') WHERE id = ?"
        );
        $stmt->execute([...$params, (int) $task['id']]);

        $updated = self::findByIdForUser((int) $task['id'], (int) $task['user_id']);
        assert($updated !== null);

        return $updated;
    }

    public static function delete(int $id): void
    {
        $stmt = Database::pdo()->prepare('DELETE FROM tasks WHERE id = ?');
        $stmt->execute([$id]);
    }
}
