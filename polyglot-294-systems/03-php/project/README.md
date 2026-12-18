# 🚀 MiniFW-PHP — مینی‌فریم‌ورک CMS با همان API فایل زمینه

> پروژه پایانی بسته PHP: «هسته‌ای شبیه Laravel، اما با ساختار ساده‌تر و قابل‌درک‌تر» — دقیقاً همان هدف فایل زمینه (سیستم.md). APIها هم‌سبک فایل زمینه‌اند: `$app->get('/users', [Controller::class, 'index'])` و `$container->bind(...)`.

## ⚡ اجرا

```bash
php project/main.php
```

خروجی: دموی کامل CMS (۲۰ سناریو: ثبت‌نام/ورود/دسته/مقاله/انتشار/لایک/دیدگاه/مدیریت + خطاهای 401/403/404/422) + لاگ‌ها + تاریخچه رویدادها. **تست‌شده با PHP 8.4 — همه‌ی statusها درست.**

نیازمندی: PHP 8.1+ (برای enum و readonly). بدون Composer — autoloader PSR-4 داخل `main.php`.

## 🏛️ معماری

```
project/
├── main.php                 ← autoloader + بوت + seed + دموی end-to-end
├── .env                     ← APP_ENV / APP_SECRET (#10)
└── src/
    ├── Core/
    │   ├── Application.php  ← هسته: handle() + Exception Handler (#15) + Lifecycle (#14)
    │   ├── Container.php    ← Service Container (#7) + DI با Reflection auto-wiring (#8)
    │   └── Errors.php       ← سلسله‌مراتب AppError → 404/401/403/409/422/500
    ├── Config/Config.php    ← Config (#9) + .env parser (#10)
    ├── Routing/Router.php   ← Routing (#1) — {param} + GET/POST/PUT/PATCH/DELETE
    ├── Http/
    │   ├── Message.php      ← Request (#3) + Response (#4) — json/html/redirect
    │   ├── Context.php      ← آبجکت مشترک request/response/app/user
    │   ├── Controllers.php  ← Controller System (#6) + Gate/Policy (#36..38)
    │   └── providers.php    ← Service Provider (#18) — ثبت سرویس‌ها + مسیرها
    ├── Middleware/
    │   ├── Pipeline.php     ← Middleware Pipeline onion (#5)
    │   └── Builtin.php      ← Logger#225 · RateLimiter#39 · CORS#43 · SecurityHeaders#44 · Auth#21 · RoleGuard#35
    ├── Events/Dispatcher.php ← Event System (#11..13) + wildcard + audit (#238)
    ├── Validation/Validator.php ← Validation (#134) — ruleهای رشته‌ای فارسی
    ├── Repository/Repository.php ← Repository (#128) + SoftDelete#147 + Pagination#138
    ├── Auth/AuthService.php  ← Auth#21 · Login#23 · Token#28 · Role#35 · Permission#36 · Policy#37 · Gate#38 · bcrypt
    ├── Queue/Queue.php       ← Queue#169 · Job#170 · Retry#174 · Failed#175 · Priority#176
    └── Cms/Services.php      ← Article#57 · Category#58 · Comment#60 · Like#61 · Moderation#66 · Draft#69 · Publish#70 · Slug#72
```

## 🎯 نکات آموزشی این پیاده‌سازی

| سیستم | پیاده‌سازی | نکته |
|--------|------------|------|
| Container #7 | Reflection auto-wiring | `singleton(UserService::class)` — وابستگی‌ها خودکار حل می‌شوند |
| Middleware #5 | onion + `Context` object | چون ctx آبجکت است، `user` بین لایه‌ها مشترک است (درس مثال ۱۵) |
| Autoloading #252 | spl_autoload_register | PSR-4 + classmap — همان کاری که Composer می‌کند |
| Errors #15 | Exception hierarchy | `AppError` با `status` → هندلر مرکزی → JSON |
| Queue #169 | با retry/backoff | ایمیل پس از پاسخ — کاربر معطل نمی‌شود |

## 🗺️ مسیرها (همه تست‌شده)

`GET /health` · `POST /register` · `POST /login` · `POST /logout` · `GET /me` · `GET /articles` · `GET /articles/{id}` · `POST /articles` · `PUT /articles/{id}` · `DELETE /articles/{id}` · `POST /articles/{id}/publish` · `POST /articles/{id}/like` · `GET|POST /articles/{id}/comments` · `GET|POST /categories` · `GET /admin/dashboard` · `GET /admin/comments/pending` · `PATCH /comments/{id}/moderate`

## 🔁 ادامه‌ی نقشه راه (مرحله ۵ تا ۱۰ فایل زمینه)

- **مرحله ۲ واقعی:** `DatabaseRepository` با PDO بنویسید که همان interface `Repository` را پیاده کند — هیچ کد دیگری عوض نمی‌شود!
- **مرحله ۵:** `FileUploadService` + middleware multipart
- **مرحله ۶:** `src/Commerce/` با الگوی `Cms/Services.php`
- **مرحله ۷:** Scheduler با `cron` expression ساده در `Queue`
- **مرحله ۱۰:** تست با PHPUnit برای `Validator` و `Router`
