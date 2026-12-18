<?php

declare(strict_types=1);

/**
 * سرویس کاتالوگ (Catalog Service) — سرویس PHP مستقل که با این دستور بالا می‌آید:
 *   php -S 127.0.0.1:18001 project/catalog_service.php
 *
 * صاحب «کتاب‌ها، قیمت‌ها و موجودی» است و دیتابیسِ خودش (فایل JSON جدا) را دارد —
 * هیچ سرویس دیگری حق ندارد مستقیم به این فایل دست بزند؛ فقط از HTTP.
 *
 * مسیرها:
 *   GET  /health
 *   GET  /books            فهرست کتاب‌ها با موجودی فعلی
 *   GET  /books/{id}       یک کتاب
 *   POST /reserve          رزرو موجودی (کاهش) — قلب هماهنگی با سرویس سفارش
 */

require_once __DIR__ . '/src/Http.php';

use function Ms\Http\request_json;
use function Ms\Http\respond_json;

/** کاتالوگ اولیه — قیمت‌ها؛ موجودی پایه در INITIAL_STOCKS */
const BOOKS = [
    1 => ['id' => 1, 'title' => 'Clean Architecture', 'price' => 620_000],
    2 => ['id' => 2, 'title' => 'PHP Objects, Patterns, and Practice', 'price' => 480_000],
    3 => ['id' => 3, 'title' => 'Domain-Driven Design', 'price' => 750_000],
];

/** موجودی پایه‌ی اول دمو */
const INITIAL_STOCKS = [1 => 10, 2 => 4, 3 => 8];

/** مسیر دیتابیس خصوصی این سرویس (Database per Service) */
function store_path(): string
{
    return getenv('CATALOG_STORE') ?: sys_get_temp_dir() . '/microservices-catalog.json';
}

/** @return array<int, int> bookId => موجودی فعلی */
function load_stocks(): array
{
    $raw = @file_get_contents(store_path());
    $decoded = $raw === false ? null : json_decode($raw, true);
    if (is_array($decoded) && $decoded !== []) {
        return array_map('intval', $decoded);
    }

    // اولین اجرا: از موجودی پایه شروع کن و فایل را بساز
    $stocks = INITIAL_STOCKS;
    save_stocks($stocks);

    return $stocks;
}

/** @param array<int, int> $stocks */
function save_stocks(array $stocks): void
{
    file_put_contents(store_path(), json_encode($stocks), LOCK_EX);
}

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$stocks = load_stocks();

if ($method === 'GET' && $path === '/health') {
    respond_json(200, ['status' => 'ok', 'service' => 'catalog']);
}

if ($method === 'GET' && $path === '/books') {
    $books = array_map(
        static fn (array $book): array => $book + ['stock' => $stocks[$book['id']] ?? 0],
        array_values(BOOKS),
    );
    respond_json(200, ['books' => $books]);
}

if ($method === 'GET' && preg_match('#^/books/(\d+)$#', $path, $matches) === 1) {
    $book = BOOKS[(int) $matches[1]] ?? null;
    if ($book === null) {
        respond_json(404, ['error' => "کتاب شماره {$matches[1]} پیدا نشد."]);
    }
    respond_json(200, $book + ['stock' => $stocks[$book['id']]]);
}

if ($method === 'POST' && $path === '/reserve') {
    $items = request_json()['items'] ?? null;
    if (!is_array($items) || $items === []) {
        respond_json(400, ['error' => 'بدنه‌ی نامعتبر: items خالی است.']);
    }

    // اول همه را چک کن، بعد همه را کم کن — نه نصفه‌نیمه
    $missing = [];
    $reserved = [];
    $total = 0;
    foreach ($items as $item) {
        $bookId = (int) ($item['bookId'] ?? 0);
        $qty = (int) ($item['qty'] ?? 0);
        $book = BOOKS[$bookId] ?? null;
        if ($book === null) {
            respond_json(404, ['error' => "کتاب شماره {$bookId} در کاتالوگ نیست."]);
        }
        if ($qty < 1) {
            respond_json(400, ['error' => 'تعداد هر کتاب باید حداقل ۱ باشد.']);
        }
        if (($stocks[$bookId] ?? 0) < $qty) {
            $missing[] = ['bookId' => $bookId, 'title' => $book['title'], 'requested' => $qty, 'available' => $stocks[$bookId] ?? 0];
            continue;
        }
        $reserved[] = ['bookId' => $bookId, 'title' => $book['title'], 'qty' => $qty, 'price' => $book['price']];
        $total += $book['price'] * $qty;
    }

    if ($missing !== []) {
        // ۴۰۹: قیمت و مبلغ درست ولی موجودی نیست — سرویس سفارش تصمیم می‌گیرد چه کند
        respond_json(409, ['error' => 'موجودی برای همه‌ی کتاب‌ها کافی نیست.', 'missing' => $missing]);
    }

    foreach ($reserved as $line) {
        $stocks[$line['bookId']] -= $line['qty'];
    }
    save_stocks($stocks);

    respond_json(200, ['reserved' => $reserved, 'total' => $total]);
}

respond_json(404, ['error' => "مسیر {$method} {$path} در سرویس کاتالوگ وجود ندارد."]);
