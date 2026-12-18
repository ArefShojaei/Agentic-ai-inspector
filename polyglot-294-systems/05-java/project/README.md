# 🚀 MiniFW (Java 21) — مینی‌فریم‌ورک CMS پیاده‌سازی‌شده با الگوهای فایل زمینه

> پروژه پایانی بسته Java: یک مینی‌فریم‌ورک کامل که سیستم‌های **مرحله ۱ تا ۴** نقشه راه فایل زمینه (سیستم.md) را پیاده‌سازی می‌کند — با معماری «هسته‌ای شبیه Laravel اما ساده‌تر و قابل‌درک‌تر»، تماماً با stdlib جاوا و **بدون هیچ وابستگی خارجی**.

## ⚡ اجرا

```bash
./build.sh
# یا دستی:
source /home/z/my-project/toolchain/env.sh
javac -d out $(find src -name '*.java')
java -cp out minifw.Main demo-output.txt
```

خروجی: گزارش کامل سناریوی end-to-end (ثبت‌نام → ورود → ساخت/ویرایش/انتشار مقاله → لایک → دیدگاه → مدیریت → حذف نرم → صف کارها) + جدول لاگ هر درخواست + Audit Trail + فهرست سیستم‌های فعال. همین خروجی در `demo-output.txt` ذخیره می‌شود.

نیازمندی: **JDK 21** (برای record/sealed/pattern matching). وابستگی خارجی: **هیچ**.

## 🏛️ معماری

```
project/
├── build.sh                  ← کامپایل (javac) + اجرای دمو
├── env.txt                   ← Environment (#10) — شبیه‌سازی .env
└── src/minifw/
    ├── Main.java             ← نقطه‌ی ورود: سناریوی دمو + گزارش نهایی
    ├── Application.java      ← بوت Container، ثبت مسیرها/middleware/Event/Job (#14,#18)
    ├── Container.java        ← Service Container (#7) + DI (#8): bind/singleton/resolve
    ├── Config.java           ← Configuration (#9) + Environment (#10)
    ├── Router.java           ← Routing (#1): GET/POST/PUT/PATCH/DELETE + {id} + query string
    ├── Request.java          ← Request (#3) + Response (#4) با کدهای 200/201/401/403/404/409/422/429
    ├── Middleware.java       ← Middleware System (#5) — ترکیب لایه‌ها (الگوی پیاز)
    ├── RateLimiter.java      ← Rate Limiter (#39) — پنجره‌ی زمانی برای هر IP
    ├── Validator.java        ← Data Validation (#134) — قواعد + errors bag → 422
    ├── Roles.java            ← Role (#35) + Permission (#36) به‌صورت enum
    ├── AuthService.java      ← Auth (#21) · Login (#23) · Registration (#24) · Logout (#25)
    │                          · Token (#28) · Role assign (#51) · Gate (#38) · Policy (#37)
    ├── Logger.java           ← Logger + Audit Trail (#49)
    ├── EventBus.java         ← Event (#11) · Dispatcher (#12) · Observer (#13)
    ├── JobQueue.java         ← Queue (#169) · Job (#170) · Worker (#171) · Retry (#174)
    │                          · Failed Job (#175) · Priority (#176)
    ├── Repository.java       ← Repository (#128) · Pagination (#138) · Soft Delete (#147) · Restore (#145)
    ├── Cms.java              ← CMS (#56): Article (#57) · Comment (#60) · Like (#61)
    │                          · Moderation (#66) · Draft/Publish (#69/#70) · Slug (#72)
    └── Controllers.java      ← Controller System (#6) — منطق هر مسیر
```

## 📐 جریان یک درخواست (Lifecycle #14)

```
Request (method, path, body, token)
   │
   ▼
Application.handle: جدا کردن query string → Router.match
   │  مسیر ناشناخته ────────► 404
   ▼
Middleware Pipeline: Logger (زمان‌سنجی) → RateLimiter (429)
   │
   ▼
Controller (منطق) ──► Validator (#134) ──خطا──► 422 + errors bag
   │                                        │
   ▼ 401 بدون توکن / 403 نقش کافی نیست      ✓
   ▼
AuthService / Policy (#37) ──► Repository (#128) ──► داده (in-memory)
   │
   ├──► EventBus.dispatch (RSS، Audit، اطلاع‌رسانی)
   └──► JobQueue.push (ایمیل خوش‌آمد، notify) ──► Worker با Retry (#174)
   │
   ▼
Response(status, body) ──► لاگ + جدول گزارش دمو
```

## 🗺️ مسیرهای API

| Method | مسیر | توضیح | محافظت |
|--------|------|-------|--------|
| POST | `/register` | ثبت‌نام (+422 اعتبارسنجی، 409 تکراری) | — |
| POST | `/login` | ورود → توکن (#28) | — |
| POST | `/logout` | خروج (#25) | token |
| GET | `/articles` | لیست منتشرشده‌ها + `?page=` (صفحه‌بندی #138) | — |
| POST | `/articles` | ساخت مقاله (draft) | WRITER/ADMIN |
| PUT | `/articles/{id}` | ویرایش — Policy: فقط نویسنده یا ADMIN | token |
| POST | `/articles/{id}/publish` | انتشار (#70) + Event + Job | WRITER/ADMIN |
| DELETE | `/articles/{id}` | حذف نرم (#147) — Policy نویسنده | token |
| POST | `/articles/{id}/comments` | ثبت دیدگاه (PENDING #66) | token |
| PATCH | `/comments/{id}/moderate` | approve/reject — فقط ADMIN | ADMIN |
| POST | `/articles/{id}/like` | لایک — یکتا (409 تکراری) | token |
| GET | `/admin/dashboard` | آمار — فقط ADMIN | ADMIN |
| — | مسیر ناشناخته | 404 | — |

کدهای وضعیت در دمو: 200/201 (موفق)، 401 (بدون لاگین)، 403 (نقش کافی نیست)، 404 (نبود مسیر/رکورد)، 409 (تکراری)، 422 (اعتبارسنجی)، 429 (Rate limit).

## 📚 فهرست سیستم‌های فایل زمینه که پیاده شده‌اند

| # | سیستم | کلاس/مکان |
|---|--------|-----------|
| 1 | Routing System | `Router` — پارامتر `{id}` با regex + query string |
| 3, 4 | Request / Response | `Request`, `Request.Response` |
| 5 | Middleware System | `Middleware` — Logger + RateLimiter با composition |
| 6 | Controller System | `Controllers` — یک متد per route |
| 7, 8 | Container + DI | `Container` — bind/singleton/resolve با `Supplier` |
| 9, 10 | Config + Env | `Config` — خواندن `env.txt` |
| 11, 12, 13 | Event / Dispatcher / Observer | `EventBus` — user.registered, article.published, comment.moderated, article.liked |
| 14 | Lifecycle | `Application.handle` — مسیر → middleware → کنترلر → پاسخ |
| 15 | Exception Handler | try/catch در `Application.handle` → 500 + audit |
| 21-25, 28 | Auth/Login/Register/Logout/Token | `AuthService` — SHA-256 + توکن |
| 35, 36, 37, 38 | Role/Permission/Policy/Gate | `Roles`, `AuthService.can/canEditArticle` |
| 39 | Rate Limiter | `RateLimiter` — پنجره‌ی زمانی per-IP → 429 |
| 49 | Audit Trail | `Logger.audit` — همه‌ی عملیات حساس |
| 51 | Role Management | `AuthService.assignRole` |
| 56, 57 | CMS + Article | `Cms.Article` — draft/published/archived |
| 60 | Comment System | `Cms.Comment` — PENDING/APPROVED/REJECTED |
| 61 | Like System | `Cms.Like` — لایک یکتا (کلید articleId+email) |
| 66 | Moderation System | `moderateComment` — فقط ADMIN |
| 69, 70 | Draft / Publishing | چرخه draft → publish با Event و Job |
| 72 | Slug Manager | `Cms.slugify` — «آموزش جاوا ۲۱!» → «آموزش-جاوا-۲۱» |
| 128 | Repository System | `Repository<E>` — Generic in-memory |
| 138 | Pagination | `Repository.paginate` — صفحه/اندازه/فیلتر/مرتب |
| 145, 147 | Restore / Soft Delete | علامت‌گذاری به‌جای حذف + بازگردانی |
| 169, 170, 171 | Queue / Job / Worker | `JobQueue` — ArrayDeque + handler map |
| 174, 175 | Retry / Failed Job | تلاش مجدد `notify.subscribers` (تلاش ۱ fail، تلاش 2 موفق) |
| 176 | Job Priority | اولویت هر نوع job هنگام ثبت handler |

## 🔬 نکات پیاده‌سازی در Java

- **ایمنی نوع در کامپایل**: `Repository<E extends Model<E>>` با self-type — مدل‌ها باید `withId/isSoftDeleted/restored` داشته باشند.
- **Policy نویسنده**: `canEditArticle(user, authorEmail)` — WRITER فقط مقاله‌ی خودش، ADMIN همه (403 در غیر این صورت).
- **Middleware**: هر لایه `Function` روی endpoint است؛ ترکیب با `andThen` — همان الگوی Onion.
- **Retry قطعی در دمو**: handler `notify.subscribers` در تلاش اول خطا می‌دهد تا خروجی `retry` قابل مشاهده باشد.
- **RateLimiter**: برای دموی تک‌IP، سقف ۶۰ درخواست در ۱۰ دقیقه تنظیم شده؛ در پروداکشن مثل `6/10s` گذاشته می‌شود (429).

خروجی نمونه‌ی اجرا در `demo-output.txt` (166 خط): جدول ۳۳ درخواست با متد/مسیر/وضعیت/زمان، ۲۰ ردیف Audit Trail و فهرست ۱۹ خانواده‌ی سیستم فعال.
