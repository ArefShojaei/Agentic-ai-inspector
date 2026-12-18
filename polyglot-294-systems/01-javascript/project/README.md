# 🚀 MiniFW (JavaScript) — مینی‌فریم‌ورک CMS پیاده‌سازی‌شده با الگوهای فایل زمینه

> پروژه پایانی بسته JavaScript: یک مینی‌فریم‌ورک کامل که سیستم‌های **مرحله ۱ تا ۴** نقشه راه فایل زمینه (سیستم.md) را پیاده‌سازی می‌کند — با معماری «هسته‌ای شبیه Laravel اما ساده‌تر و قابل‌درک‌تر» (طبق هدف فایل زمینه).

## ⚡ اجرا

```bash
node project/src/main.js
```

خروجی: گزارش کامل یک سناریوی end-to-end (ثبت‌نام → ورود → ساخت دسته/مقاله → انتشار → لایک → دیدگاه → مدیریت → خطاها) + لاگ اپلیکیشن + فهرست سیستم‌های فعال. گزارش در `demo-output.txt` هم ذخیره می‌شود.

وابستگی خارجی: **هیچ** — فقط Node.js 20+ (برای ES Modules و `#private`).

## 🏛️ معماری

```
project/
├── package.json              ← {"type": "module"}
├── .env                      ← APP_ENV / APP_SECRET (Environment #10)
└── src/
    ├── main.js               ← نقطه‌ی ورود: بوت + seed + سناریوی دمو
    ├── core/
    │   ├── application.js    ← هسته‌ی اپ: بوت‌استرپ، هندل درخواست، Exception Handler
    │   ├── container.js      ← Service Container (#7) + DI (#8)
    │   ├── repository.js     ← Repository درون‌حافظه‌ای (#128) + Soft Delete (#147)
    │   └── queue.js          ← Queue (#169) + Job (#170) + Retry (#174)
    ├── config/config.js      ← Config (#9) + Environment (.env) (#10)
    ├── events/dispatcher.js  ← Event Dispatcher (#12) + Observer (#13) + wildcard
    ├── http/
    │   ├── message.js        ← Request (#3) + Response (#4)
    │   ├── controllers.js    ← Controller System (#6) — منطق مسیرها
    │   └── providers.js      ← Service Provider (#18) — ثبت middlewareها + مسیرها
    ├── routing/router.js     ← Routing System (#1) — GET/POST/PUT/PATCH/DELETE + :params
    ├── middleware/
    │   ├── pipeline.js       ← Middleware System (#5) — الگوی Onion
    │   └── builtin.js        ← Logger · RateLimiter · Auth · CORS · CSRF · SecurityHeaders
    ├── validation/validator.js ← Data Validation (#134) + Rule + پیام فارسی
    ├── auth/auth.js          ← Auth (#21) · Login (#23) · Token (#28) · Role/Permission/Policy/Gate
    └── cms/
        ├── article.js        ← Article (#57) · Category (#58) · Slug (#72) · Draft/Publish (#69/#70)
        └── social.js         ← Comment (#60) · Like (#61) · Moderation (#66)
```

## 📐 جریان یک درخواست (Lifecycle #14)

```
Request
   │
   ▼
Router.match(method, path) ──✗──► 404 (Exception Handler #15)
   │ ✓
   ▼
Middleware Pipeline (الگوی Onion):
   CORS → SecurityHeaders → Logger → RateLimiter → BodyParser → [auth برای مسیرهای محافظت‌شده]
   │
   ▼
Controller (منطق) ──► Validator (#134) ──✗──► 422 + errors
   │                                     ✓
   ▼                                     ▼
Service (Article/Comment/...) ──► Repository (#128) ──► داده
   │
   ├──► EventDispatcher.dispatch("article.published", ...) ──► Observerها (Notification #76)
   └──► Queue.push("email.welcome", ...) ──► Worker اجرای پس‌زمینه (#169)
   │
   ▼
Response.json(...) ──► { status, headers, body }
```

## 🗺️ مسیرهای API

| Method | مسیر | توضیح | محافظت |
|--------|------|-------|--------|
| GET | `/health` | Health Check (#232) | — |
| POST | `/register` | ثبت‌نام (#24) | — |
| POST | `/login` | ورود → token + csrfToken (#23) | — |
| POST | `/logout` | خروج (#25) | token |
| GET | `/me` | کاربر جاری | auth |
| GET | `/articles` | لیست منتشرشده‌ها (فیلتر/جستجو/صفحه‌بندی) | — |
| GET | `/articles/:id` | مشاهده (بازدید++) | — |
| POST | `/articles` | ساخت مقاله (draft) | auth + `article.create` |
| PUT | `/articles/:id` | ویرایش | auth + Policy نویسنده/ادمین |
| DELETE | `/articles/:id` | حذف منطقی (#147) | auth + Policy |
| POST | `/articles/:id/publish` | انتشار (#70) | auth نویسنده/ادمین |
| POST | `/articles/:id/like` | لایک toggle (#61) | auth |
| GET | `/articles/:id/comments` | دیدگاه‌های تأییدشده | — |
| POST | `/articles/:id/comments` | ثبت دیدگاه (pending) | auth |
| PATCH | `/comments/:id/moderate` | تأیید/رد (#66) | admin/editor |
| GET | `/categories` | لیست دسته‌ها | — |
| POST | `/categories` | ساخت دسته | auth |
| GET | `/admin/dashboard` | آمار (#55) | admin/editor |
| GET | `/admin/comments/pending` | صف مدیریت دیدگاه | admin/editor |

## 🔬 سیستم‌های فایل زمینه که پیاده شدند

**مرحله ۱ — Core:** Routing #1 · HTTP Request #3 · Response #4 · Middleware #5 · Controller #6 · Service Container #7 · DI #8 · Config #9 · Environment #10 · Event System #11 · Event Dispatcher #12 · Observer #13 · Lifecycle #14 · Exception Handler #15 · Helper #17 · Service Provider #18

**مرحله ۲ — Data:** Repository #128 · Validation #134 · Pagination #138 (+meta) · Filtering #141 · Sorting #142 · Soft Delete #147

**مرحله ۳ — Security:** Authentication #21 · Authorization #22 · Login #23 · Register #24 · Logout #25 · Token Manager #28 · Role #35 · Permission #36 · Policy #37 · Gate #38 · Rate Limiter #39 · CSRF #40 · XSS-safe JSON output #41 · CORS #43 · Security Headers #44

**مرحله ۴ — CMS:** Admin Panel #54 · Dashboard #55 · Article #57 · Category #58 · Comment #60 · Like #61 · Moderation #66 · Activity(رویدادها) #67 · Draft #69 · Publishing #70 · Slug #72

**پشتیبان مرحله ۵+ :** Queue #169 · Job #170 · Worker #171 · Retry #174 · Failed Jobs #175 · Job Priority #176 · Notification via Events #76 · Logger #225 · Health Check #232

## 🧪 تست

تست خودکار درون `main.js` تعبیه شده (سناریوی کامل با assert روی status codes). اجرا:

```bash
node project/src/main.js   # باید بدون خطا تمام شود و همه‌ی statusها درست باشند
```

آنچه در دمو تأیید می‌شود:
- ثبت‌نام/ورود/توکن، خطای 401 برای مسیر محافظت‌شده بدون توکن
- Gate/Policy: editor می‌تواند مقاله‌ی خودش را منتشر/ویرایش کند؛ حذف فقط admin
- draft تا publish نشود 404 است؛ بعد از انتشار بازدید شمرده می‌شود
- دیدگاه تا تأیید مدیر دیده نمی‌شود (moderation)
- اعتبارسنجی 422 با پیام فارسی برای فیلدهای نامعتبر
- 404 مسیر ناشناخته، Rate limiter آماده‌ی فعال‌سازی

## 🔁 چطور Development ادامه دهید (نگاشت به نقشه راه ۱۰ مرحله‌ای)

- **مرحله ۵:** در `middleware/builtin.js` یک `fileUpload` اضافه کنید (File Upload #151) و سرویس ذخیره در `core/` بنویسید.
- **مرحله ۶:** `src/commerce/` بسازید: `Cart`، `Order`، `Coupon` — همان الگوی `cms/article.js` (سرویس + Repository + رویداد).
- **مرحله ۷:** Scheduler با `setInterval` + جدول cron ساده در `core/`.
- **مرحله ۸:** یک `CacheStore` با TTL در `core/cache.js` (#205) و اتصال آن به Repository (Read-through).
- **مرحله ۱۰:** تست‌های unit با `node:test` برای `Validator` و `Router`.

هر سیستم جدید باید: یک فایل مستقل + ثبت در Container (providers) + رویدادهای مشخص + تست داشته باشد — همان «استاندارد پیاده‌سازی» بخش ۴ فایل زمینه.
