<?php

/**
 * درخواست HTTP (Request)
 * ------------------------
 * این کلاس تمام اطلاعات درخواستِ کاربر را در یک شیء مرتب جمع می‌کند:
 *   method, uri, headers, query (?page=2), body, cookies, files
 *
 * چرا یک کلاس Request به‌جای استفاده‌ی مستقیم از $_GET و $_POST؟
 *   ۱) تست‌پذیری: می‌شود یک Request ساختگی ساخت (بدون وب‌سرور)
 *   ۲) امنیت: همه‌ی ورودی‌ها از یک دروازه‌ی مشخص عبور می‌کنند
 *   ۳) خوانایی: $request->input('email') خواناتر از $_POST['email'] است
 *
 * نکته‌ی امنیتی مهم:
 *   ورودی کاربر هرگز قابل اعتماد نیست؛ فقط «عنوان» است، نه «مقدار معتبر».
 */

declare(strict_types=1);

namespace App\Core;

final class Request
{
    private function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,      // پارامترهای ?key=value
        public readonly array $body,       // بدنه‌ی درخواست (POST / JSON)
        public readonly array $headers,    // هدرهای HTTP
        public readonly array $cookies,
        public readonly array $files,
        public readonly string $rawContent,
        public readonly array $server,     // متغیرهای $_SERVER
    ) {
    }

    /**
     * ساخت از متغیرهای سراسری PHP (در حالت واقعی وب).
     */
    public static function capture(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $path = parse_url($uri, PHP_URL_PATH) ?: '/';

        // تشخیص بدنه: اگر JSON است دیکود کن، وگرنه $_POST
        $raw = file_get_contents('php://input') ?: '';
        $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
        $body = $_POST;
        if (str_contains($contentType, 'application/json') && $raw !== '') {
            $decoded = json_decode($raw, true);
            $body = is_array($decoded) ? $decoded : [];
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            '/' . trim($path, '/'),
            $_GET,
            $body,
            array_change_key_case(function_exists('getallheaders') ? (getallheaders() ?: []) : [], CASE_LOWER),
            $_COOKIE,
            $_FILES,
            $raw,
            $_SERVER,
        );
    }

    /**
     * ساخت دستی برای تست‌ها و دموهای CLI.
     * Request::create('/api/posts', 'POST', ['title' => '...'])
     */
    public static function create(string $path, string $method = 'GET', array $body = [], array $query = [], array $headers = []): self
    {
        return new self(
            strtoupper($method),
            '/' . trim($path, '/'),
            $query,
            $body,
            array_change_key_case($headers, CASE_LOWER),
            [],
            [],
            is_array($body) ? json_encode($body, JSON_UNESCAPED_UNICODE) ?: '' : '',
            [],
        );
    }

    /**
     * گرفتن مقدار ورودی؛ اول بدنه بعد query (مثل Laravel).
     */
    public function input(string $key, mixed $default = null): mixed
    {
        return $this->body[$key] ?? $this->query[$key] ?? $default;
    }

    /** فقط پارامتر Query String (?page=2) */
    public function queryParam(string $key, mixed $default = null): mixed
    {
        return $this->query[$key] ?? $default;
    }

    /** گرفتن یک هدر (کلیدها lowercase هستند) */
    public function header(string $key, ?string $default = null): ?string
    {
        $normalized = strtolower($key);
        if (isset($this->headers[$normalized])) {
            $value = $this->headers[$normalized];
            return is_array($value) ? (string) reset($value) : (string) $value;
        }
        // جست‌وجو در server هم (نمونه: HTTP_AUTHORIZATION)
        $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $key));
        return $this->server[$serverKey] ?? $default;
    }

    /** آیا درخواست از نوع JSON است؟ */
    public function expectsJson(): bool
    {
        return str_contains($this->header('accept', '') ?? '', 'application/json')
            || str_contains($this->header('content-type', '') ?? '', 'application/json');
    }

    /** IP کاربر (با در نظر گرفتن پروکسی) */
    public function ip(): string
    {
        return (string) ($this->server['HTTP_X_FORWARDED_FOR'] ?? $this->server['REMOTE_ADDR'] ?? '0.0.0.0');
    }

    /** مقدار پارامتر مسیر، مثل {id} در /posts/{id} */
    public function param(string $key): mixed
    {
        return $this->routeParams[$key] ?? null;
    }

    /** پارامترهای مسیر — از سمت Router پر می‌شود */
    public array $routeParams = [];

    public function setRouteParams(array $params): void
    {
        $this->routeParams = $params;
    }
}
