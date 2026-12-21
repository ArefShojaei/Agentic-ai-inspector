<?php

// TaskController: full CRUD over tasks, strictly scoped to the current user.
// کنترلر تسک: CRUD کامل روی تسک‌ها، فقط برای کاربر جاری.

declare(strict_types=1);

namespace Api\Controllers;

use Api\Core\Request;
use Api\Core\Response;
use Api\Core\Validator;
use Api\Models\Task;

final class TaskController
{
    private const STATUSES = ['todo', 'doing', 'done'];

    // GET /api/tasks?status=&page=&limit= — list with filter + pagination
    // GET /api/tasks?status=&page=&limit= — فهرست با فیلتر و صفحه‌بندی
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        if ($status !== null && !in_array($status, self::STATUSES, true)) {
            return Response::badRequest('status must be one of: todo, doing, done.');
        }

        // page starts at 1; limit is clamped to 1..50
        // صفحه از ۱ شروع می‌شود؛ limit بین ۱ تا ۵۰ محدود می‌شود
        $page = max(1, (int) $request->query('page', '1'));
        $limit = min(50, max(1, (int) $request->query('limit', '10')));

        $userId = (int) $request->user()['id'];
        $result = Task::paginate($userId, $status, $page, $limit);

        return Response::ok([
            'data' => array_map(self::present(...), $result['rows']),
            'meta' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $result['total'],
                'pages' => (int) ceil($result['total'] / $limit),
            ],
        ]);
    }

    // POST /api/tasks — create a task, answer 201
    // POST /api/tasks — ساخت تسک، پاسخ 201
    public function store(Request $request): Response
    {
        $data = $request->body();

        $errors = Validator::validate($data, [
            'title' => 'required|max:255',
            'description' => 'max:2000',
            'status' => 'in:todo,doing,done',
        ]);
        if ($errors !== []) {
            return Response::unprocessable($errors);
        }

        $task = Task::create(
            (int) $request->user()['id'],
            (string) $data['title'],
            (string) ($data['description'] ?? ''),
            (string) ($data['status'] ?? 'todo'),
        );

        return Response::created(['task' => self::present($task)]);
    }

    // GET /api/tasks/{id} — one task; other users' tasks simply do not exist (404)
    // GET /api/tasks/{id} — یک تسک؛ تسک کاربران دیگر اصلا وجود ندارد (404)
    public function show(Request $request): Response
    {
        $task = Task::findByIdForUser($this->id($request), (int) $request->user()['id']);
        if ($task === null) {
            return Response::notFound('Task not found.');
        }

        return Response::ok(['task' => self::present($task)]);
    }

    // PUT /api/tasks/{id} — partial update of own task
    // PUT /api/tasks/{id} — به‌روزرسانی جزئیِ تسک خودِ کاربر
    public function update(Request $request): Response
    {
        $data = $request->body();

        $errors = Validator::validate($data, [
            'title' => 'max:255',
            'description' => 'max:2000',
            'status' => 'in:todo,doing,done',
        ]);
        if ($errors !== []) {
            return Response::unprocessable($errors);
        }

        // At least one updatable field must be sent
        // حداقل یک فیلد قابل ویرایش باید فرستاده شود
        if (array_intersect(['title', 'description', 'status'], array_keys($data)) === []) {
            return Response::unprocessable(['title' => ['at least one of title, description, status is required.']]);
        }

        $task = Task::findByIdForUser($this->id($request), (int) $request->user()['id']);
        if ($task === null) {
            return Response::notFound('Task not found.');
        }

        $updated = Task::update($task, $data);

        return Response::ok(['task' => self::present($updated)]);
    }

    // DELETE /api/tasks/{id} — delete own task, answer 204 (no body)
    // DELETE /api/tasks/{id} — حذف تسک خود، پاسخ 204 (بدون بدنه)
    public function destroy(Request $request): Response
    {
        $task = Task::findByIdForUser($this->id($request), (int) $request->user()['id']);
        if ($task === null) {
            return Response::notFound('Task not found.');
        }

        Task::delete((int) $task['id']);

        return Response::noContent();
    }

    // Route param {id} must be an integer; anything else is "not found"
    // پارامتر مسیر {id} باید عدد صحیح باشد؛ غیر از آن یعنی «پیدا نشد»
    private function id(Request $request): int
    {
        $raw = $request->param('id') ?? '0';
        return ctype_digit($raw) ? (int) $raw : 0;
    }

    // Whitelist output fields
    // فهرست سفید فیلدهای خروجی
    private static function present(array $task): array
    {
        return [
            'id' => (int) $task['id'],
            'title' => $task['title'],
            'description' => $task['description'],
            'status' => $task['status'],
            'created_at' => $task['created_at'],
            'updated_at' => $task['updated_at'],
        ];
    }
}
