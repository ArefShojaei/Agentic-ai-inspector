<?php

declare(strict_types=1);

namespace Ms\Http;

/**
 * کلاینت HTTP مینیمال — file_get_contents + stream context، بدون هیچ پکیجی.
 * هم دمو (demo.php) با آن درخواست می‌زند و هم سرویس سفارش برای حرف‌زدن
 * با سرویس کاتالوگ؛ در میکروسرویس، شبکه خودِ زبانِ روزمره‌ی شماست.
 */
final class HttpClient
{
    /** @return array{status: int, body: mixed, error: ?string} */
    public static function get(string $url, float $timeout = 2.0): array
    {
        return self::send('GET', $url, null, $timeout);
    }

    /** @return array{status: int, body: mixed, error: ?string} */
    public static function post(string $url, array $payload, float $timeout = 2.0): array
    {
        return self::send('POST', $url, $payload, $timeout);
    }

    /** @param array<string, mixed>|null $payload */
    private static function send(string $method, string $url, ?array $payload, float $timeout): array
    {
        $options = [
            'method' => $method,
            'header' => "Content-Type: application/json\r\nAccept: application/json\r\n",
            'ignore_errors' => true, // بدنه‌ی پاسخِ 4xx/5xx را هم بخوان
            'timeout' => $timeout,
        ];
        if ($payload !== null) {
            $options['content'] = json_encode($payload, JSON_UNESCAPED_UNICODE);
        }

        $raw = @file_get_contents($url, false, stream_context_create(['http' => $options]));
        if ($raw === false) {
            // اتصال برقرار نشد: سرویس پایین است، پورت بسته است یا timeout
            return ['status' => 0, 'body' => null, 'error' => 'اتصال برقرار نشد (سرویس پایین است یا timeout)'];
        }

        // کد وضعیت از هدرهایی که file_get_contents پر کرده است
        $status = 0;
        foreach ($http_response_header ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $matches)) {
                $status = (int) $matches[1];
                break;
            }
        }

        return ['status' => $status, 'body' => json_decode($raw, true), 'error' => null];
    }
}

/** پاسخ JSON با کد وضعیت — برای فایل‌های سرویس که با php -S بالا می‌آیند */
function respond_json(int $status, mixed $data): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/** بدنه‌ی JSON درخواست ورودی — اگر نامعتبر باشد آرایه‌ی خالی می‌دهد */
function request_json(): array
{
    $decoded = json_decode((string) file_get_contents('php://input'), true);

    return is_array($decoded) ? $decoded : [];
}
