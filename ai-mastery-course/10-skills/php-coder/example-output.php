<?php

declare(strict_types=1);

/**
 * Example output of the php-coder skill (chapter 10, AI mastery course).
 * نمونه خروجی اسکیل php-coder از فصل ۱۰ دوره تسلط بر هوش مصنوعی.
 *
 * Request: "Write a clean TaskRepository with paginated fetch per user,
 * create, update with ownership check, and delete."
 * درخواست: «یک TaskRepository تمیز بنویس: فهرست صفحه‌بندی‌شده برای کاربر،
 * ساخت، به‌روزرسانی با چک مالکیت، و حذف.»
 *
 * Note: in a real project TaskStatus lives in its own file (one class per
 * file, PSR-12); it is inlined here to keep the example self-contained.
 * نکته: در پروژه واقعی، TaskStatus فایل خودش را دارد (یک کلاس در یک فایل،
 * طبق PSR-12)؛ اینجا برای خودکفا بودن مثال، کنار همین فایل آمده است.
 */

namespace App\Repository;

use PDO;

enum TaskStatus: string
{
    case Todo  = 'todo';
    case Doing = 'doing';
    case Done  = 'done';
}

final class TaskRepository
{
    private const BASE_SELECT = 'SELECT id, user_id, title, description, status, created_at FROM tasks';

    private const MAX_PER_PAGE = 100;

    public function __construct(private readonly PDO $pdo)
    {
    }

    /**
     * Paginated task list for one user, newest first.
     * فهرست صفحه‌بندی‌شده کارهای یک کاربر، از جدید به قدیم.
     *
     * @return array{items: list<array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function findForUser(int $userId, int $page = 1, int $perPage = 20): array
    {
        // Clamp inputs so bad pagination values cannot break the query
        // ورودی‌ها را محدود کن تا مقدارهای نامعتبر کوئری را نشکنند
        $page    = max(1, $page);
        $perPage = min(self::MAX_PER_PAGE, max(1, $perPage));
        $offset  = ($page - 1) * $perPage;

        $countStmt = $this->pdo->prepare('SELECT COUNT(*) FROM tasks WHERE user_id = :user_id');
        $countStmt->execute(['user_id' => $userId]);
        $total = (int) $countStmt->fetchColumn();

        $stmt = $this->pdo->prepare(
            self::BASE_SELECT . ' WHERE user_id = :user_id ORDER BY created_at DESC LIMIT :limit OFFSET :offset'
        );
        // Bind LIMIT/OFFSET as integers; string binding fails on some drivers
        // LIMIT و OFFSET را از نوع عدد صحیح مقید کن؛ مقیدسازی رشته‌ای روی بعضی درایورها خطا می‌دهد
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        $items = array_map(
            static fn (array $row): array => self::hydrate($row),
            $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [],
        );

        return [
            'items' => $items,
            'total' => $total,
            'page'  => $page,
            'pages' => (int) ceil($total / $perPage),
        ];
    }

    /**
     * Create one task and return its new id.
     * یک کار جدید بساز و شناسه‌اش را برگردان.
     */
    public function create(
        int $userId,
        string $title,
        ?string $description = null,
        TaskStatus $status = TaskStatus::Todo,
    ): int {
        $stmt = $this->pdo->prepare(
            'INSERT INTO tasks (user_id, title, description, status)
             VALUES (:user_id, :title, :description, :status)'
        );
        $stmt->execute([
            'user_id'     => $userId,
            'title'       => $title,
            'description' => $description,
            'status'      => $status->value,
        ]);

        return (int) $this->pdo->lastInsertId();
    }

    /**
     * Update title/description of a task owned by the given user.
     * عنوان و توضیحات کارِ متعلق به کاربر را به‌روزرسانی کن.
     *
     * Ownership lives in the WHERE clause: a task that belongs to another
     * user matches zero rows and simply returns false — no leak, no update.
     * مالکیت داخل شرط WHERE است: کارِ کاربر دیگر هیچ ردیفی پیدا نمی‌کند و
     * متد false برمی‌گرداند — نه نشتی، نه به‌روزرسانی.
     */
    public function update(int $taskId, int $userId, string $title, ?string $description = null): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tasks
             SET title = :title, description = :description
             WHERE id = :task_id AND user_id = :user_id'
        );
        $stmt->execute([
            'title'       => $title,
            'description' => $description,
            'task_id'     => $taskId,
            'user_id'     => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Move a task to another status, again owned by the given user.
     * وضعیت کارِ متعلق به کاربر را عوض کن.
     */
    public function updateStatus(int $taskId, int $userId, TaskStatus $status): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE tasks SET status = :status WHERE id = :task_id AND user_id = :user_id'
        );
        $stmt->execute([
            'status'  => $status->value,
            'task_id' => $taskId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Delete a task owned by the given user.
     * کارِ متعلق به کاربر را حذف کن.
     */
    public function delete(int $taskId, int $userId): bool
    {
        $stmt = $this->pdo->prepare(
            'DELETE FROM tasks WHERE id = :task_id AND user_id = :user_id'
        );
        $stmt->execute([
            'task_id' => $taskId,
            'user_id' => $userId,
        ]);

        return $stmt->rowCount() > 0;
    }

    /**
     * Human-readable Persian label for a status.
     * برچسب فارسی خوانا برای یک وضعیت.
     */
    public static function statusLabel(TaskStatus $status): string
    {
        // match: exhaustive expression, no accidental fallthrough
        // match: عبارت جامع، بدون سرریز ناخواسته case
        return match ($status) {
            TaskStatus::Todo  => 'در انتظار انجام',
            TaskStatus::Doing => 'در حال انجام',
            TaskStatus::Done  => 'تمام‌شده',
        };
    }

    /**
     * Cast raw database row into domain types.
     * مقادیر خام دیتابیس را به انواع دامنه تبدیل کن.
     *
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    private static function hydrate(array $row): array
    {
        $status = TaskStatus::from($row['status']);

        return [
            'id'           => (int) $row['id'],
            'user_id'      => (int) $row['user_id'],
            'title'        => $row['title'],
            'description'  => $row['description'],
            'status'       => $status,
            'status_label' => self::statusLabel($status),
            'created_at'   => $row['created_at'],
        ];
    }
}

/*
 * Usage example — named arguments read better at the call site:
 * مثال استفاده — آرگومان‌های نامی در محل فراخوانی خواناترند:
 *
 *   $repo   = new TaskRepository($pdo);
 *   $result = $repo->findForUser(userId: 7, page: 2, perPage: 10);
 *   $taskId = $repo->create(userId: 7, title: 'نوشتن مستندات API');
 *
 * NULL-safe operator: chains do not crash on a missing link:
 * عملگر NULL-safe: زنجیره روی حلقه‌ی غایب خطا نمی‌دهد:
 *
 *   $ownerName = $task?->author?->name;
 *
 * Key decisions (as required by the skill's response rules):
 * تصمیم‌های کلیدی (طبق قواعد پاسخ اسکیل):
 * 1. Ownership checked in WHERE, not in a separate query — one round trip,
 *    no race condition between check and update.
 *    ۱. مالکیت داخل WHERE چک می‌شود، نه در کوئری جدا — یک رفت‌وبرگشت و بدون
 *    شانس از دست رفتن مالکیت بین چک و به‌روزرسانی.
 * 2. hydrate() converts DB scalars to types (int, enum) at the boundary,
 *    so the rest of the app never touches raw strings.
 *    ۲. hydrate مقادیر خام را در مرز لایه به نوع‌های واقعی تبدیل می‌کند تا
 *    بقیه برنامه هرگز با رشته خام کار نکند.
 * 3. rowCount() > 0 signals "not found or not yours" without extra queries.
 *    ۳. rowCount > 0 یعنی «پیدا نشد یا مال شما نبود»؛ بدون کوئری اضافه.
 *
 * Suggested tests:
 * تست‌های پیشنهادی:
 * - findForUser: seed 25 tasks for user 7, request page 2 with perPage 10,
 *   expect 10 items and pages = 3.
 *   findForUser: ۲۵ کار برای کاربر ۷ بکار، صفحه ۲ با perPage=10 بخواه؛
 *   انتظار: ۱۰ آیتم و pages = 3.
 * - update: try updating a task of user 8 while passing userId 7 — expect
 *   false and no changed rows.
 *   update: کار کاربر ۸ را با userId=7 به‌روزرسانی کن؛ انتظار: false و بدون تغییر.
 */
