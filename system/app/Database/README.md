# ماژول Database — دسترسی به داده

## چی هست؟
لایه‌ی دیتابیس قابل‌حمل: Connection با PDO، QueryBuilder زنجیره‌ای،
Schema Builder، سیستم Migration، Seeder، Paginator و مدل پایه.

## فایل‌ها
| فایل | نقش |
|---|---|
| `Connection.php` | اتصال PDO + تراکنش (`transaction()` با rollback خودکار) |
| `QueryBuilder.php` | ساخت SQL امن با binding خودکار (ضد SQL Injection) |
| `Schema.php` + `Blueprint.php` | ساخت جدول با کد PHP به‌جای SQL خام |
| `Migrator.php` / `Migration.php` | نسخه‌بندی ساختار دیتابیس (up/down/rollback) |
| `Model.php` | مدل پایه (Active Record) با fillable، soft delete، timestamps |
| `Paginator.php` | صفحه‌بندی Offset **و** Cursor (سبک اینستاگرام) |
| `Seeder.php` | داده‌ی اولیه‌ی واقعی (ادمین، دسته‌ها) |

## مثال
```php
$posts = $db->table('posts')
    ->where('status', 'published')
    ->where('views', '>', 100)
    ->orderBy('created_at', 'desc')
    ->limit(10)->get();

// صفحه‌بندی Cursor برای فید بی‌نهایت:
$feed = $paginator->cursorPaginate('posts', $cursor, 15);
```

## چرا مهم است؟
- امنیت: همه‌چیز از prepared statement می‌گذرد
- Migration یعنی ساختار دیتابیس مثل کد versioning می‌شود — تیم‌ها همیشه sync می‌مانند

## فیچرهای قابل ساخت
- هر مدیریتی، گزارش با فیلتر، جستجو، خروجی Excel، پنل CRUD کامل
