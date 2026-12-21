<?php

// Request object: one place that knows how HTTP input looks (method, path, query, JSON body, headers).
// شیء Request: تنها جایی که ورودی HTTP (متد، مسیر، کوئری، بدنه JSON، هدرها) را می‌شناسد.

declare(strict_types=1);

namespace Api\Core;

use JsonException;

final class Request
{
    /** @var array<string, string> route parameters like ['id' => '3'] / پارامترهای مسیر مثل ['id' => '3'] */
    private array $routeParams = [];

    /** @var array<string, mixed> authenticated user, attached by AuthMiddleware / کاربر احراز هویت‌شده که توسط AuthMiddleware الصاق می‌شود */
    private array $user = [];

    private function __construct(
        private string $method,      // HTTP verb / فعل HTTP
        private string $path,       // URI path without query string / مسیر بدون رشته کوئری
        private array $query,       // $_GET / پارامترهای کوئری
        private string $rawBody,    // php://input / بدنه خام درخواست
        private string $authHeader, // Authorization header / هدر Authorization
    ) {
    }

    // Build a Request from PHP superglobals
    // ساخت شیء Request از سوپرگلوبال‌های PHP
    public static function capture(): self
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = (string) parse_url($uri, PHP_URL_PATH);

        return new self(
            (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            rtrim($path, '/') ?: '/',
            $_GET,
            (string) file_get_contents('php://input'),
            (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? ''),
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    // Read one query parameter (?page=1 ...) with an optional default
    // خواندن یک پارامتر کوئری (?page=1 ...) با مقدار پیش‌فرض اختیاری
    public function query(string $key, ?string $default = null): ?string
    {
        $value = $this->query[$key] ?? $default;
        return $value === null ? null : (string) $value;
    }

    // Parse the JSON body once; empty body means "no data".
    // بدنه JSON را یک‌بار می‌خواند؛ بدنه خالی یعنی «بدون داده».
    // Malformed JSON throws JsonException -> index.php answers 400.
    // JSON خراب JsonException پرتاب می‌کند -> index.php با 400 جواب می‌دهد.
    public function body(): array
    {
        if (trim($this->rawBody) === '') {
            return [];
        }

        $decoded = json_decode($this->rawBody, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }

    // Extract the token from "Authorization: Bearer <token>"
    // استخراج توکن از هدر «Authorization: Bearer <token>»
    public function bearerToken(): ?string
    {
        if (preg_match('/^Bearer\s+(\S+)$/i', $this->authHeader, $m) === 1) {
            return $m[1];
        }

        return null;
    }

    // Route parameters are set by the Router after a successful match
    // پارامترهای مسیر بعد از تطبیق موفق، توسط Router ست می‌شوند
    public function setParams(array $params): void
    {
        $this->routeParams = $params;
    }

    public function param(string $key): ?string
    {
        return $this->routeParams[$key] ?? null;
    }

    // Current authenticated user (filled by AuthMiddleware)
    // کاربر جاری احراز هویت‌شده (توسط AuthMiddleware پر می‌شود)
    public function setUser(array $user): void
    {
        $this->user = $user;
    }

    /** @return array<string, mixed> */
    public function user(): array
    {
        return $this->user;
    }
}
