<?php

/**
 * پاسخ HTTP (Response)
 * -----------------------
 * ساخت پاسخِ برگشتی به کاربر: کد وضعیت، هدرها و بدنه.
 *
 * ساختار:
 *   Response::json(['ok' => true], 200)
 *   Response::html('<h1>سلام</h1>')
 *   Response::redirect('/login')
 *
 * نکته آموزشی:
 *   الگوی «Fluent / Method Chaining» را ببین:
 *   (new Response(200))->withHeader('X-Foo', 'bar')->json([...])
 *   هر متد $this برمی‌گرداند تا زنجیره‌ای ادامه دهیم.
 */

declare(strict_types=1);

namespace App\Core;

final class Response
{
    public function __construct(
        private int $status = 200,
        private array $headers = [],
        private string $body = '',
    ) {
    }

    public static function json(mixed $data, int $status = 200): self
    {
        $response = new self($status);
        $response->body = (string) json_encode(
            $data,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT
        );
        $response->headers['Content-Type'] = 'application/json; charset=utf-8';
        return $response;
    }

    public static function html(string $html, int $status = 200): self
    {
        $response = new self($status);
        $response->body = $html;
        $response->headers['Content-Type'] = 'text/html; charset=utf-8';
        return $response;
    }

    public static function text(string $text, int $status = 200): self
    {
        $response = new self($status);
        $response->body = $text;
        $response->headers['Content-Type'] = 'text/plain; charset=utf-8';
        return $response;
    }

    public static function redirect(string $location, int $status = 302): self
    {
        $response = new self($status);
        $response->headers['Location'] = $location;
        return $response;
    }

    public static function noContent(): self
    {
        return new self(204);
    }

    /** افزودن هدر به پاسخ */
    public function withHeader(string $key, string $value): self
    {
        $this->headers[$key] = $value;
        return $this;
    }

    /** افزودن کوکی به پاسخ */
    public function withCookie(string $name, string $value, int $expire = 0, array $options = []): self
    {
        $this->cookies[] = compact('name', 'value', 'expire') + $options;
        return $this;
    }

    private array $cookies = [];

    public function getStatus(): int
    {
        return $this->status;
    }

    public function getHeaders(): array
    {
        return $this->headers;
    }

    public function getBody(): string
    {
        return $this->body;
    }

    /**
     * ارسال پاسخ به خروجی (در محیط وب واقعی).
     * در دموی CLI همین متد محتوای پاسخ را برمی‌گرداند تا قابل چاپ باشد.
     */
    public function send(): string
    {
        if (!in_array(PHP_SAPI, ['cli', 'phpdbg', 'embed'], true)) {
            http_response_code($this->status);
            foreach ($this->headers as $key => $value) {
                header("{$key}: {$value}");
            }
            foreach ($this->cookies as $cookie) {
                setcookie($cookie['name'], $cookie['value'], $cookie['expire'] ?? 0);
            }
            echo $this->body;
            return $this->body;
        }

        // CLI: به‌جای header() متن خلاصه‌ی پاسخ را برگردان
        return "HTTP {$this->status}\n" . $this->body;
    }
}
