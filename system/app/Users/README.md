# ماژول Users — پروفایل و روابط کاربری

## چی هست؟
مدیریت پروفایل (مثل Edit Profile اینستاگرام) + سیستم Follow.

## فایل‌ها
| فایل | نقش |
|---|---|
| `ProfileRepositoryInterface.php` + `UserProfileRepository.php` | الگوی Repository — سرویس به interface تکیه می‌کند (تست‌پذیر و قابل‌تعویض) |
| `ProfileService.php` | ویرایش bio/آواتار/سایت با قوانین کسب‌وکار (بیو ۱۶۰ کاراکتر مثل توییتر) |
| `FollowService.php` | follow/unfollow + آمار پروفایل + رویداد `user.followed` |

## مثال
```php
$profile = $profileService->updateProfile($userId, ['bio' => 'PHP Dev']);
$stats = $followService->stats($userId); // {posts, followers, following}
```

## نکته‌ی آموزشی
سه لایه: Controller (فقط HTTP) → Service (منطق) → Repository (SQL).
این SRP در عمل است؛ تغییر دیتابیسِ پروفایل هیچ سرویسی را نمی‌شکند.

## فیچرهای قابل ساخت
- صفحه‌ی پروفایل شبکه اجتماعی، بلاک‌کردن کاربر، «پیشنهاد افراد آشنا»
