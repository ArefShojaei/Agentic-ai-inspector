# ماژول Cache — کش و قفل

## چی هست؟
«جواب سنگین را نگه دار؛ دفعه‌ی بعد مستقیم بده.»

## فایل‌ها
| فایل | نقش |
|---|---|
| `CacheInterface.php` | قرارداد store |
| `ArrayStore.php` | درون‌حافظه (تست/درخواست جاری) |
| `FileStore.php` | فایل serialized — بدون Redis کش پایدار! |
| `TagDecorator.php` | گروه‌بندی با تگ + باطل‌سازی گروهی |
| `CacheLock.php` | ضد Cache Stampede + الگوی `remember()` |
| `CacheManager.php` | ساخت store بر اساس config |

## مثال
```php
$stats = $cache->remember('site.stats', 600, fn() => heavyQuery());
$cache->store()->set('key', $value, 3600, tags: ['posts']);
$cache->store()->invalidateTag('posts');  // بعد از publish
```

## مفهوم Stampede
کش پرطرفدار منقضی شد → ۵۰۰ درخواست همزمان به DB! قفل فقط به اولین اجازه‌ی
بازمحاسبه می‌دهد؛ بقیه منتظر یا مستقیم محاسبه می‌کنند.

## فیچرهای قابل ساخت
- داشبورد سریع، گزارش‌های گران، هر endpoint پربازدید
