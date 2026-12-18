# ماژول Jobs — نمونه‌ی کارهای صف

## فایل‌ها
| فایل | نقش |
|---|---|
| `SendNewsletterJob.php` | ایمیل بعد از publish (شکست → retry → failed_jobs) |
| `SyncSearchIndexJob.php` | sync با موتور جستجو |
| `AlwaysFailingJob.php` | برای دیدن رفتار retry |

## چرا کلاس و نه Closure؟
Job باید serialize شود و بین پروسه‌ها منتقل شود؛ Closure آن را از دست می‌دهد.
