# ماژول Queue — کارهای پس‌زمینه و زمان‌بند

## چی هست؟
«کار سنگین را به بعد بسپار»: ایمیل، گزارش، sync جستجو — بدون معطل‌کردن کاربر.

## فایل‌ها
| فایل | نقش |
|---|---|
| `JobInterface.php` / `QueuedJob.php` | قرارداد Job + DTO |
| `DatabaseQueue.php` | صف روی SQLite (بدون Redis) با رزرو و تأخیر |
| `QueueWorker.php` | اجرای Job با تزریق وابستگی + **Retry با Backoff** (۱۰s→۳۰s→۹۰s) |
| `Scheduler.php` | cron در کد: daily('02:00')، everyMinutes(5) — فقط یک خط crontab |

## مثال
```php
$queue->push(SendNewsletterJob::class, ['postId' => 4], 'emails');
// worker (cron یا دستی):
php console queue:work        // موفق/تلاش‌مجدد/failed_jobs
php console schedule:run       // تسک‌های رسیده‌ی زمانشان
```

## فیچرهای قابل ساخت
- خبرنامه‌ی انبوه، پردازش ویدئو، گزارش شبانه، هر کاری که کاربر را معطل نکند
