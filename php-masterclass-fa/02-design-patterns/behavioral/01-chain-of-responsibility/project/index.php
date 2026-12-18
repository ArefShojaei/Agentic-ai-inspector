<?php

declare(strict_types=1);

/**
 * مینی‌پروژه: زنجیره‌ی میدلور احراز هویت با الگوی زنجیره‌ی مسئولیت.
 * ترتیب زنجیره: CORS → Throttle → Auth → Handler نهایی (معادل Controller)
 * اجرا: php project/index.php
 */

require_once __DIR__ . '/Request.php';
require_once __DIR__ . '/Response.php';
require_once __DIR__ . '/Middleware.php';
require_once __DIR__ . '/BaseMiddleware.php';
require_once __DIR__ . '/CorsMiddleware.php';
require_once __DIR__ . '/ThrottleMiddleware.php';
require_once __DIR__ . '/AuthMiddleware.php';
require_once __DIR__ . '/FinalHandler.php';

/**
 * ساخت زنجیره از داخل به بیرون.
 * این همان کاری است که Laravel در Pipeline انجام می‌دهد.
 */
function buildPipeline(): Middleware
{
    return new CorsMiddleware(          // اولین حلقه: CORS
        new ThrottleMiddleware(         // سپس: محدودیت نرخ
            new AuthMiddleware(         // سپس: احراز هویت
                new FinalHandler()      // حلقه‌ی آخر: منطق اصلی
            )
        )
    );
}

// ---------- سناریو ۱: درخواست سالم — کل زنجیره سبز ----------
echo '=== سناریو ۱: درخواست کاملاً معتبر ===', PHP_EOL;
$pipeline = buildPipeline();
$ok = new Request(
    path: '/api/products',
    token: 'token-sara-123',
    origin: 'https://shop.example',
);
echo $pipeline->handle($ok), PHP_EOL, PHP_EOL;

// ---------- سناریو ۲: CORS رد می‌کند — بقیه اجرا نمی‌شود ----------
echo '=== سناریو ۲: دامنه‌ی ناشناس (توقف در CORS) ===', PHP_EOL;
$pipeline = buildPipeline();
$badCors = new Request(
    path: '/api/products',
    token: 'token-sara-123',
    origin: 'https://evil.example',
);
echo $pipeline->handle($badCors), PHP_EOL, PHP_EOL;

// ---------- سناریو ۳: توکن غلط — CORS و Throttle سبز، Auth رد ----------
echo '=== سناریو ۳: توکن نامعتبر (توقف در Auth) ===', PHP_EOL;
$pipeline = buildPipeline();
$noAuth = new Request(
    path: '/api/products',
    token: 'wrong-token',
    origin: 'https://shop.example',
);
echo $pipeline->handle($noAuth), PHP_EOL, PHP_EOL;

// ---------- سناریو ۴: Rate limit — چهارمین درخواست رد می‌شود ----------
echo '=== سناریو ۴: بمباران درخواست (توقف در Throttle) ===', PHP_EOL;
$pipeline = buildPipeline();
for ($i = 1; $i <= 4; $i++) {
    echo "-- درخواست {$i}:", PHP_EOL;
    $spam = new Request(
        path: '/api/products',
        token: 'token-ali-456',
        origin: 'https://shop.example',
        ip: '5.5.5.5',
    );
    echo $pipeline->handle($spam), PHP_EOL;
}
