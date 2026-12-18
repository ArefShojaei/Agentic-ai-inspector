<?php

declare(strict_types=1);

/**
 * سرویس سفارش (Order Service) — سرویس PHP مستقل که با این دستور بالا می‌آید:
 *   CATALOG_URL=http://127.0.0.1:18001 php -S 127.0.0.1:18002 project/order_service.php
 *
 * صاحب «سفارش‌ها» است و برای قیمت و رزرو موجودی، از روی شبکه با سرویس کاتالوگ
 * حرف می‌زند — نمی‌داند کاتالوگ چطور ذخیره می‌کند و مستقیم به داده‌ی او دست نمی‌زند.
 *
 * مسیرها:
 *   GET  /health
 *   GET  /orders            فهرست سفارش‌ها
 *   POST /orders            ثبت سفارش (customer + quantities) → تماس HTTP با کاتالوگ
 */

require_once __DIR__ . '/src/Http.php';

use Ms\Http\HttpClient;
use function Ms\Http\request_json;
use function Ms\Http\respond_json;

/** مسیر دیتابیس خصوصی این سرویس (Database per Service) */
function store_path(): string
{
    return getenv('ORDER_STORE') ?: sys_get_temp_dir() . '/microservices-orders.json';
}

/** @return list<array<string, mixed>> */
function load_orders(): array
{
    $raw = @file_get_contents(store_path());
    $decoded = $raw === false ? null : json_decode($raw, true);

    return is_array($decoded) ? $decoded : [];
}

/** @param list<array<string, mixed>> $orders */
function save_orders(array $orders): void
{
    file_put_contents(store_path(), json_encode($orders, JSON_UNESCAPED_UNICODE), LOCK_EX);
}

/** آدرس سرویس کاتالوگ — تنها همسایه‌ای که این سرویس می‌شناسد */
function catalog_base_url(): string
{
    return rtrim((string) (getenv('CATALOG_URL') ?: 'http://127.0.0.1:18001'), '/');
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ($method === 'GET' && $path === '/health') {
    respond_json(200, ['status' => 'ok', 'service' => 'orders']);
}

if ($method === 'GET' && $path === '/orders') {
    respond_json(200, ['orders' => load_orders()]);
}

if ($method === 'POST' && $path === '/orders') {
    $body = request_json();
    $customer = trim((string) ($body['customer'] ?? ''));
    $quantities = $body['quantities'] ?? [];

    if ($customer === '') {
        respond_json(400, ['error' => 'نام مشتری نمی‌تواند خالی باشد.']);
    }
    if (!is_array($quantities) || $quantities === []) {
        respond_json(400, ['error' => 'سبد خرید خالی است.']);
    }

    // ۱) از سرویس کاتالوگ، رزرو موجودی و قیمت بگیر — این تماسِ شبکه است
    $items = [];
    foreach ($quantities as $bookId => $qty) {
        $items[] = ['bookId' => (int) $bookId, 'qty' => (int) $qty];
    }
    $reservation = HttpClient::post(catalog_base_url() . '/reserve', ['items' => $items], timeout: 3.0);

    $orders = load_orders();
    $orderId = sprintf('ORD-SVC-%03d', count($orders) + 1);

    // ۲) سه حالت دارد: رزرو موفق، موجودی ناکافی، سرویس کاتالوگ پایین
    if ($reservation['status'] === 0) {
        // شبکه شکست خورد — در دنیای واقعی این‌جا قلبِ Saga است:
        // سفارش را «در انتظار» ثبت می‌کنیم و بعدا (صف/retry) دوباره تلاش می‌کنیم
        $orders[] = [
            'order_id' => $orderId, 'customer' => $customer, 'items' => $items,
            'total' => null, 'status' => 'pending', 'note' => 'سرویس کاتالوگ در دسترس نیست؛ بعدا دوباره تلاش می‌شود.',
        ];
        save_orders($orders);
        respond_json(503, [
            'error' => 'سرویس کاتالوگ در دسترس نیست؛ سفارش در وضعیت pending ذخیره شد.',
            'order_id' => $orderId,
        ]);
    }

    if ($reservation['status'] === 409) {
        $orders[] = [
            'order_id' => $orderId, 'customer' => $customer, 'items' => $items,
            'total' => null, 'status' => 'rejected',
            'note' => 'موجودی کافی نبود.',
        ];
        save_orders($orders);
        respond_json(409, ['error' => 'موجودی کافی نیست.', 'order_id' => $orderId, 'missing' => $reservation['body']['missing'] ?? []]);
    }

    if ($reservation['status'] !== 200) {
        respond_json(502, ['error' => 'پاسخ غیرمنتظره از سرویس کاتالوگ.', 'catalog_status' => $reservation['status']]);
    }

    // ۳) رزرو موفق — سفارش قطعی می‌شود
    $order = [
        'order_id' => $orderId,
        'customer' => $customer,
        'items' => $reservation['body']['reserved'] ?? [],
        'total' => $reservation['body']['total'] ?? 0,
        'status' => 'confirmed',
    ];
    $orders[] = $order;
    save_orders($orders);

    respond_json(201, $order);
}

respond_json(404, ['error' => "مسیر {$method} {$path} در سرویس سفارش وجود ندارد."]);
