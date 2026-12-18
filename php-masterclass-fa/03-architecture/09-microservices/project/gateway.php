<?php

declare(strict_types=1);

/**
 * دروازه‌ی API (API Gateway) — نقطه‌ی ورودِ واحدِ دنیای بیرون به سرویس‌ها:
 *   CATALOG_URL=... ORDERS_URL=... php -S 127.0.0.1:18003 project/gateway.php
 *
 * کلاینت فقط همین آدرس را می‌شناسد؛ گیت‌وی مسیر را به سرویس مناسب می‌برد.
 *
 * مسیرها:
 *   GET  /health           وضعیت مجموعه (پرسیدن از هر دو سرویس)
 *   GET  /catalog/books    پروکسی به سرویس کاتالوگ
 *   GET  /orders           پروکسی به سرویس سفارش
 *   POST /orders           پروکسی به سرویس سفارش
 */

require_once __DIR__ . '/src/Http.php';

use Ms\Http\HttpClient;
use function Ms\Http\respond_json;

function catalog_base_url(): string
{
    return rtrim((string) (getenv('CATALOG_URL') ?: 'http://127.0.0.1:18001'), '/');
}

function orders_base_url(): string
{
    return rtrim((string) (getenv('ORDERS_URL') ?: 'http://127.0.0.1:18002'), '/');
}

/** پاسخ سرویسِ پایین را به کلاینت به‌صورت 502 ترجمه می‌کنیم */
function relay(array $result): never
{
    if ($result['status'] === 0) {
        respond_json(502, ['error' => 'سرویسِ پشت این مسیر پاسخ نمی‌دهد.']);
    }
    respond_json($result['status'], $result['body'] ?? null);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($method === 'GET' && $path === '/health') {
    $catalog = HttpClient::get(catalog_base_url() . '/health', 1.0);
    $orders = HttpClient::get(orders_base_url() . '/health', 1.0);
    respond_json(200, [
        'gateway' => 'ok',
        'catalog' => $catalog['status'] === 200 ? 'ok' : 'down',
        'orders' => $orders['status'] === 200 ? 'ok' : 'down',
    ]);
}

if ($method === 'GET' && $path === '/catalog/books') {
    relay(HttpClient::get(catalog_base_url() . '/books', 2.0));
}

if ($method === 'GET' && $path === '/orders') {
    relay(HttpClient::get(orders_base_url() . '/orders', 2.0));
}

if ($method === 'POST' && $path === '/orders') {
    $body = json_decode((string) file_get_contents('php://input'), true);
    relay(HttpClient::post(orders_base_url() . '/orders', is_array($body) ? $body : [], 5.0));
}

respond_json(404, ['error' => "مسیر {$method} {$path} روی گیت‌وی وجود ندارد."]);
