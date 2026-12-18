# 🚀 MiniFW (Dart) — مینی‌فریم‌ورک CMS پیاده‌سازی‌شده با الگوهای فایل زمینه

> پروژه پایانی بسته Dart: یک مینی‌فریم‌ورک کامل که سیستم‌های **مرحله ۱ تا ۴** نقشه راه فایل زمینه (سیستم.md) را پیاده‌سازی می‌کند — با معماری «هسته‌ای شبیه Laravel اما ساده‌تر و قابل‌درک‌تر»، همه با **Dart خالص و فقط stdlib** (بدون هیچ وابستگی خارجی).

## ⚡ اجرا

```bash
# از ریشه‌ی بسته (08-dart):
dart run project/bin/minifw.dart
```

خروجی: گزارش کامل یک سناریوی end-to-end (ثبت‌نام → ورود → ساخت دسته/مقاله → انتشار → لایک → دیدگاه → مدیریت → داشبورد → صف → خطاها) به‌همراه لاگ اپلیکیشن، Audit Trail و فهرست سیستم‌های فعال. همین خروجی به‌صورت خودکار در `project/demo-output.txt` ذخیره می‌شود.

## 🏛️ معماری

```
project/
├── pubspec.yaml                 ← فقط نام پکیج؛ بدون هیچ وابستگی
├── bin/
│   └── minifw.dart              ← نقطه‌ی ورود: بوت + سناریوی کامل دمو + ذخیره‌ی خروجی
└── lib/
    ├── core/
    │   ├── application.dart     ← Kernel/Lifecycle #14 + Exception Handler #15 + Provider #18
    │   ├── container.dart       ← Service Container #7 + DI #8
    │   ├── config.dart          ← Config #9 + Environment #10
    │   ├── events.dart          ← Event Bus #11-13 + Logger #225 + Audit #67 + HttpException#15
    │   ├── queue.dart           ← Queue #169 · Job #170 · Worker #171 · Retry #174 · Failed #175
    │   └── repository.dart      ← Repository #128 + Soft Delete #147 + Pagination #138
    ├── http/
    │   ├── message.dart         ← Request #3 + Response #4 + RateLimiter #39
    │   └── controllers.dart     ← Controller System #6 — منطق همه‌ی مسیرها
    ├── routing/router.dart      ← Routing System #1 — RegExp + named groups + Slug #72
    ├── middleware/pipeline.dart ← Middleware #5 (Onion) — SecurityHeaders/Logger/RateLimit/Auth
    ├── validation/validator.dart← Validation #134 — Rule + پیام فارسی → 422
    ├── auth/auth.dart           ← Auth #21-25 · Token #28 · Role #35 · Permission #36 · Policy #37 · Gate #38
    └── cms/models.dart          ← Article #57 · Category #58 · Comment #60 · Like #61
                                   · Moderation #66 · Draft #69 · Publish #70
```

## 📐 جریان یک درخواست (Lifecycle #14)

```
Request (method, path, headers, body)
   │
   ▼
Router.match — تطبیق RegExp + استخراج پارامترهای {id} و query string
   │  ✗ → 404 (Exception Handler #15)
   ▼
Middleware Pipeline (الگوی Onion):
   SecurityHeaders #44 → Logger #225 → RateLimiter #39
   │  ✗ → 401 / 429
   ▼
Controller (#6):
   ├── Auth/Token (#21-28) → 401 اگر توکن نباشد
   ├── Gate/Policy (#36-38) → 403 اگر نقش/مالکیت ناکافی
   ├── Validator (#134) → 422 با errors فارسی
   │
   ▼
Service/Repository (#128) — داده درون‌حافظه‌ای + Soft Delete (#147)
   ├── Event Bus (#11-13) → Audit (#67) + Notification (#76)
   └── Queue (#169) → Job (#170) → Worker با Retry (#174)
   │
   ▼
Response.json — {status, headers, body}
```

## 🗺️ مسیرهای API

| Method | مسیر | توضیح | محافظت |
|--------|------|-------|--------|
| GET | `/health` | Health Check (#232) | — |
| POST | `/register` | ثبت‌نام (#24) — validation کامل | — |
| POST | `/login` | ورود → token (#23/#28) | — |
| POST | `/logout` | خروج (#25) | — |
| GET | `/categories` | لیست دسته‌ها | — |
| POST | `/categories` | ساخت دسته (#58) | auth |
| GET | `/articles` | لیست منتشرشده‌ها + صفحه‌بندی + جستجو | — |
| GET | `/articles/{id}` | مشاهده (بازدید++) — draft → 404 | — |
| POST | `/articles` | ساخت مقاله draft (#57/#69) | auth + `article.create` |
| PUT | `/articles/{id}` | ویرایش | auth + Policy نویسنده/ادمین |
| POST | `/articles/{id}/publish` | انتشار (#70) | auth نویسنده/ادمین |
| DELETE | `/articles/{id}` | حذف منطقی (#147) | auth + فقط admin |
| POST | `/articles/{id}/like` | لایک toggle (#61) | auth |
| GET | `/articles/{id}/comments` | فقط دیدگاه‌های تأییدشده | — |
| POST | `/articles/{id}/comments` | ثبت دیدگاه pending (#60) | auth |
| PATCH | `/comments/{id}/moderate` | تأیید/رد (#66) | admin/editor |
| GET | `/admin/dashboard` | آمار (#54/#55) | فقط admin |
| POST | `/admin/ping-flaky` | job ناپایدار برای نمایش Retry | فقط admin |

## 🔬 سیستم‌های فایل زمینه که پیاده شدند

**مرحله ۱ — Core:** Routing #1 · HTTP Request #3 · Response #4 · Middleware #5 · Controller #6 · Service Container #7 · DI #8 · Config #9 · Environment #10 · Event System #11 · Event Dispatcher #12 · Observer #13 · Lifecycle #14 · Exception Handler #15 · Service Provider #18

**مرحله ۲ — Data:** Repository #128 · Validation #134 · Pagination #138 (+meta) · Filtering #141 · Sorting #142 · Soft Delete #147

**مرحله ۳ — Security:** Authentication #21 · Authorization #22 · Login #23 · Register #24 · Logout #25 · Token Manager #28 · Role #35 · Permission #36 · Policy #37 · Gate #38 · Rate Limiter #39 · Security Headers #44

**مرحله ۴ — CMS:** Admin Panel #54 · Dashboard #55 · Article #57 · Category #58 · Comment #60 · Like #61 · Moderation #66 · Audit #67 · Draft #69 · Publishing #70 · Slug #72

**پشتیبان مرحله ۵+:** Queue #169 · Job #170 · Worker #171 · Retry #174 · Failed Jobs #175 · Notification via Events #76 · Logger #225 · Health Check #232

## 🧪 آنچه در دمو تأیید می‌شود

`dart run project/bin/minifw.dart` باید بدون خطا تمام شود و این رفتارها دیده شوند:

- ثبت‌نام سه نقش (admin/editor/reader) + ورود و توکن؛ validation نامعتبر → **422** با پیام فارسی
- مسیر محافظت‌شده بدون توکن → **401**؛ نقش ناکافی → **403**؛ مسیر ناشناخته → **404**
- مقاله‌ی draft تا publish نشود 404 است؛ بعد از انتشار بازدید و لایک شمرده می‌شود (toggle)
- Policy: ویرایش فقط نویسنده/ادمین؛ حذف فقط ادمین (soft delete — بعدش GET → 404)
- دیدگاه تا moderate نشود در لیست نمی‌آید؛ تأیید/رد فقط admin/editor
- داشبورد ادمین: تعداد مقاله/منتشرشده/دیدگاه در انتظار/بازدیدها
- Queue + Retry: job «flaky.service» دو بار شکست می‌خورد و تلاش سوم موفق می‌شود (#174)
- در پایان: لاگ کامل + Audit Trail + فهرست «سیستم‌های فعال» چاپ می‌شود

## 🔁 چطور Development ادامه دهید (نگاشت به نقشه راه ۱۰ مرحله‌ای)

- **مرحله ۵:** در `lib/middleware/pipeline.dart` یک `fileUploadMiddleware` اضافه کنید (File Upload #151).
- **مرحله ۶:** پوشه‌ی `lib/commerce/` بسازید: `Cart`, `Order`, `Coupon` — همان الگوی `cms/models.dart` (Entity + Repository + رویداد).
- **مرحله ۷:** Scheduler با `Timer.periodic` + جدول cron ساده در `core/`.
- **مرحله ۸:** `CacheStore` با TTL در `core/cache.dart` (#205) و اتصال Read-through به Repository.
- **مرحله ۱۰:** با `dart test` برای `Validator` و `Router` تست بنویسید (pubspec فقط `test_sdk` اضافه می‌کند).

هر سیستم جدید باید: یک فایل مستقل + ثبت در Container (بوت‌استرپ `Application`) + رویدادهای مشخص + لاگ/audit داشته باشد — همان «استاندارد پیاده‌سازی» بخش ۴ فایل زمینه.
