# ماژول Auth — احراز هویت و امنیت

## چی هست؟
«تو کیستی؟» (Authentication) و «اجازه‌ی چه کاری داری؟» (Authorization).

## فایل‌ها
| فایل | نقش |
|---|---|
| `AuthService.php` | register/login/logout با پیام خطای یکسان (ضد user enumeration) |
| `GuardInterface/SessionGuard/JwtGuard` | دو محافظ: وب (سشن) و API (توکن) — قابل افزودن OAuth2 |
| `JwtManager.php` | صدور/پارس JWT با امضای HMAC و انقضا |
| `SessionManager.php` + `CookieManager.php` | سشن امن (regenerate بعد از لاگین) + کوکی امضاشده |
| `RateLimiter.php` | ضد brute-force: ۵ تلاش/دقیقه، قفل با Retry-After |
| `AccessControl.php` | نقش‌ها (RBAC)، مجوزها، Gate/Policy با Closure |
| `PasswordResetService.php` | توکن یک‌بارمصرفِ هش‌شده با عمر ۳۰ دقیقه |
| `TotpService.php` | 2FA مثل Google Authenticator (RFC 6238) |
| `LoginHistory.php` | تاریخچه‌ی ورود («دستگاه‌های من») |
| `AuditTrail.php` | ثبت عملیات حساس: چه‌کسی، چه‌کاری، چه‌زمانی |

## مثال
```php
$user = $auth->login($email, $password, $ip);      // با rate limit
$acl->authorize('post.update', $user, $post);       // 403 اگر مال خودش نبود
$token = $jwt->issue(['sub' => $user['id']]);
```

## فیچرهای قابل ساخت
- پنل ادمین چندنقشه، ورود دومرحله‌ای، «ورود از دستگاه ناشناس!»، API عمومی با توکن
