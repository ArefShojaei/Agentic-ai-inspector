<?php
// درس ۱۰: Exception Hierarchy — پایه‌ی Exception Handler (#15)
// اجرا: php examples/10_exceptions.php

class AppError extends RuntimeException
{
    public function __construct(string $message, public readonly int $status = 500)
    {
        parent::__construct($message);
    }
}
class ValidationError extends AppError {}
class NotFoundError extends AppError {}

function findArticle(int $id): array
{
    if ($id <= 0) throw new ValidationError("شناسه باید مثبت باشد", 422);
    if ($id > 100) throw new NotFoundError("مقاله", 404);
    return ["id" => $id, "title" => "مقاله $id"];
}

// هندلر مرکزی — همان کاری که فریم‌ورک برای هر درخواست می‌کند:
function handle(callable $fn): array
{
    try {
        return ["status" => 200, "body" => $fn()];
    } catch (ValidationError $e) {
        return ["status" => $e->status, "error" => $e->getMessage()];
    } catch (NotFoundError $e) {
        return ["status" => $e->status, "error" => $e->getMessage()];
    } catch (Throwable $e) {                 // خطای غیرمنتظره
        return ["status" => 500, "error" => "خطای داخلی: " . $e->getMessage()];
    } finally {
        // پاک‌سازی منابع — همیشه اجرا می‌شود
    }
}

foreach ([5, 0, 150] as $id) {
    print_r(handle(fn () => findArticle($id)));
}

// error → exception (Error Handler #16 — خطاهای PHP را هم بگیر):
set_error_handler(function (int $no, string $msg, string $file, int $line): bool {
    throw new ErrorException($msg, 0, $no, $file, $line);
});
try {
    echo $undefinedVar;              // حالا به‌جای Notice یک Exception می‌شود
} catch (ErrorException $e) {
    echo "ErrorException: ", $e->getMessage(), "\n";
}
