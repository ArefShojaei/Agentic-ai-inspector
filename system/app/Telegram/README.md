# ماژول Telegram — ربات Bot API

## چی هست؟
کلاینت ربات تلگرام با معماری Ports & Adapters.

## فایل‌ها
| فایل | نقش |
|---|---|
| `TransportInterface.php` | پورت HTTP (زیرساخت از منطق جدا) |
| `HttpTransport.php` | آداپتور واقعی cURL — در production |
| `FakeTransport.php` | شبیه‌ساز برای دمو/تست (بدون فرستادن واقعی) |
| `TelegramClient.php` | sendMessage/sendPhoto/setWebhook/getUpdates |
| `TelegramUpdate.php` | Update خام → شیء تمیز (message/callback) |
| `CommandRouter.php` | `/start`، `/latest 2`، callback با regex + fallback |

## مثال
```php
$router->register('latest', function (TelegramUpdate $u, ?string $arg) {
    $bot->sendMessage($u->chatId, 'آخرین پست‌ها: ...');
});
$router->dispatch(TelegramUpdate::fromPayload($webhookPayload));
```

## اتصال واقعی
توکن از BotFather → `.env` → `HttpTransport` فعال کنید → `setWebhook` یا polling.
همین ربات کانال اعلان پروژه هم هست (TelegramChannel در Notification).

## فیچرهای قابل ساخت
- ربات پشتیبانی، اعلان سفارش/پرداخت، جستجوی محتوا در تلگرام، پنل ادمین داخل ربات
