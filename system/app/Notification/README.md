# ماژول Notification — اعلان چندکاناله

## چی هست؟
مرکز واحد «کسی پستت را لایک کرد» با کانال‌های قابل انتخاب توسط کاربر.

## فایل‌ها
| فایل | نقش |
|---|---|
| `NotificationChannel.php` | قرارداد کانال (LSP) |
| `DatabaseChannel.php` | ذخیره در جدول → زنگ اعلان سایت |
| `EmailChannel.php` / `SmsChannel.php` | ارسال خارجی (در دمو log می‌شود) |
| `TelegramChannel.php` | ارسال با ربات تلگرام از `telegram_links` |
| `NotificationTemplate.php` | قالب هر نوع اعلان (title/message) |
| `PreferenceManager.php` | هر کاربر برای هر نوع اعلان کانال‌هایش را انتخاب می‌کند |
| `NotificationManager.php` | هماهنگی: قالب + preference + ارسال + unread/markRead |

## مثال
```php
$notifier->notify($authorId, 'post.liked', ['post_id' => 7, 'user_id' => 3]);
$unread = $notifier->unreadCount($userId);   // badge زنگ
$notifier->markAllRead($userId);
```

## فیچرهای قابل ساخت
- زنگ اعلان کامل، تنظیمات اعلان مثل اینستاگرام، ارسال انبule خبرنامه
