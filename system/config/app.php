<?php

/**
 * فایل کانفیگ اصلی (config/app.php)
 * -----------------------------------
 * تنظیمات عمومی برنامه. مقادیر حساس (کلید‌ها) از .env می‌آیند.
 */

declare(strict_types=1);

use App\Core\Application;

return [
    'name' => 'PHP System Library',
    'env' => 'local',
    'debug' => true,

    // کلید رمزنگاری — در production حتماً از APP_KEY در .env
    'key' => '',

    // JWT
    'jwt_secret' => 'dev-jwt-secret-change-me',
    'jwt_ttl' => 3600, // ثانیه

    // سرویس‌های خارجی
    'services' => [
        'telegram' => [
            'bot_token' => '123456:demo-token',
        ],
    ],
];
