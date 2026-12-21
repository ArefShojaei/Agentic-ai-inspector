<?php

// Response object: one place that knows how HTTP output looks (status, headers, JSON body).
// شیء Response: تنها جایی که خروجی HTTP (وضعیت، هدرها، بدنه JSON) را می‌سازد.

declare(strict_types=1);

namespace Api\Core;

final class Response
{
    /** @param array<string, string> $headers */
    private function __construct(
        private mixed $data,
        private int $status,
        private array $headers = [],
    ) {
    }

    // Generic JSON response with any status code
    // پاسخ JSON عمومی با هر کد وضعیت
    public static function json(mixed $data, int $status = 200): self
    {
        return new self($data, $status);
    }

    public static function ok(mixed $data = null): self
    {
        return new self($data, 200);
    }

    public static function created(mixed $data): self
    {
        return new self($data, 201);
    }

    // 204 No Content: success with an empty body
    // 204 بدون محتوا: موفقیت با بدنه خالی
    public static function noContent(): self
    {
        return new self(null, 204);
    }

    // Uniform error shape: {"error": {"code": ..., "message": ...}}
    // قالب یکدست خطا: {"error": {"code": ..., "message": ...}}
    public static function badRequest(string $message): self
    {
        return self::errorResponse('BAD_REQUEST', $message, 400);
    }

    public static function unauthorized(string $message): self
    {
        return self::errorResponse('UNAUTHORIZED', $message, 401);
    }

    public static function notFound(string $message = 'Resource not found.'): self
    {
        return self::errorResponse('NOT_FOUND', $message, 404);
    }

    // 422 with field-by-field validation errors
    // 422 با خطاهای اعتبارسنجی فیلد-به-فیلد
    public static function unprocessable(array $errors): self
    {
        return new self([
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'message' => 'Validation failed.',
                'errors' => $errors,
            ],
        ], 422);
    }

    // Attach an extra header (used e.g. for Allow on 405)
    // افزودن هدر اضافه (مثلاً برای Allow در پاسخ 405)
    public function header(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    // Send status, headers and the JSON body to the client
    // ارسال کد وضعیت، هدرها و بدنه JSON به کلاینت
    public function send(): void
    {
        http_response_code($this->status);

        foreach ($this->headers as $name => $value) {
            header($name . ': ' . $value);
        }

        // 204 must not include a body
        // پاسخ 204 نباید بدنه داشته باشد
        if ($this->status === 204) {
            return;
        }

        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($this->data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @param array<string, string> $errors */
    private static function errorResponse(string $code, string $message, int $status): self
    {
        return new self(['error' => ['code' => $code, 'message' => $message]], $status);
    }
}
