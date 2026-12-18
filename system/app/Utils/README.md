# ماژول Utils — ابزارهای مشترک

## چی هست؟
توابع/کلاس‌هایی که همه‌ی ماژول‌ها استفاده می‌کنند.

## فایل‌ها
| فایل | نقش |
|---|---|
| `Str.php` | slug فارسی/انگلیسی، کوتاه‌سازی متن، نام تصادفی |
| `Arr.php` | dot-notation، only/except، groupBy |
| `Validator.php` | اعتبارسنجی زنجیره‌ای با ۱۶+ قانون (required/email/unique/phone/…) |
| `Sanitizer.php` | پاک‌سازی XSS، نرمال‌سازی موبایل/ایمیل ایران |
| `Crypto.php` | bcrypt برای رمز، رمزنگاری دوطرفه با Sodium، امضای HMAC |
| `Logger/*` | لاگر چندکاناله (File/Echo) با سطح‌بندی debug→error |

## مثال
```php
Validator::make($data, [
    'email'    => 'required|email|unique:users,email',
    'password' => 'required|min:8|confirmed',
    'phone'    => 'required|phone',
]);
```

## فیچرهای قابل ساخت
- هر فرم ثبت‌نام/پرداخت، توکن امضاشده برای لینک‌های فعال‌سازی، رمزنگاری فیلدهای حساس دیتابیس
