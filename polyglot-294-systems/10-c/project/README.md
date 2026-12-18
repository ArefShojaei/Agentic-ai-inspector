# 🚀 MiniFW (C) — مینی‌فریم‌ورک CMS پیاده‌سازی‌شده با C خالص

> پروژه‌ی پایانی بسته‌ی C: یک مینی‌فریم‌ورک کامل که سیستم‌های **مرحله ۱ تا ۴** نقشه‌ی راه فایل زمینه (سیستم.md) را با **C استاندارد** (فقط `stdio/stdlib/string/time`) پیاده می‌کند. چون C شیءگرایی ندارد، همه‌چیز با **struct + function pointer** ساخته شده — همین «شیءگرایی دستی» خودش مهم‌ترین درس این پروژه است.

## ⚡ اجرا

```bash
cd project
make            # کامپایل با gcc -Wall -Wextra (بدون هیچ warning)
make run        # اجرا: ./minifw
make demo       # اجرا + ذخیره‌ی خروجی در demo-output.txt
make clean      # پاک‌سازی باینری و خروجی
```

وابستگی خارجی: **هیچ** — فقط gcc (نسخه ۱۴ تست شده) و make. خروجی دمو: لاگ هر درخواست (متد، مسیر، وضعیت)، صف jobها، audit log و فهرست سیستم‌های فعال.

## 🏛️ معماری و نقشه‌ی فایل‌ها

```
project/
├── Makefile           ← all / run / demo / clean
├── core.h             ← قرارداد کل پروژه: structها، enumها، اعلان توابع
├── core.c             ← Request/Response، Router (جدول مسیرها)، Middleware زنجیره‌ای،
│                        Event/Queue، audit، slug، token، Repository داینامیک
├── auth.h / auth.c    ← register/login/token (Auth #21-25)، Policy #37، Validation دستی
├── cms.h / cms.c      ← مقاله/دیدگاه/لایک/مدیریت/داشبورد (مرحله ۳ و ۴ فایل زمینه)
├── middleware.h/.c    ← logger · rate-limiter · auth-for-admin (Middleware #5)
└── main.c             ← بوت (ثبت مسیر/میان‌افزار/شنونده)، seed، سناریوی کامل دمو
```

جریان یک درخواست (Lifecycle #14):

```
Request → Middleware زنجیره (logger → rate_limit → auth_required)
        → جدول مسیرها (method + pattern + {id})
        → Controller (handler با امضای App*,Request*,Response*)
        → Validation → Policy → Repository (آرایه‌ی داینامیک malloc/realloc)
        → Event emit → شنونده‌ها (audit + queue) → Response
```

## 🧱 الگوی «شیءگرایی دستی» (درس اصلی C)

- **struct** = داده‌ها: `Request`, `Response`, `User`, `Article`, `Comment`, `App`
- **function pointer در جدول** = متد‌های قابل تعویض: `routes[]` (هندلر هر مسیر)، `middle[]` (هر لایه)، `events[].listeners[]` (هر شنونده)
- **App singleton** = Container/DI دستی (#7/#8): همه‌ی state (کاربران، مقاله‌ها، صف، audit) یک جاست و به‌صورت `App *app` به همه‌ی توابع «تزریق» می‌شود.
- **enum** = وضعیت‌ها: `Role`, `ArticleStatus` (draft/published/deleted), `CommentStatus` (pending/approved/rejected)
- **آرایه‌ی رشد‌پذیر** (realloc دوبرابری) = Repository #128

## 🗺️ مسیرهای API

| Method | مسیر | توضیح | محافظت |
|--------|------|-------|--------|
| GET | `/` | سلام اپ | — |
| POST | `/register` | ثبت‌نام (#24) | — |
| POST | `/login` | ورود → token (#23, #28) | — |
| GET | `/me` | کاربر جاری | token |
| GET | `/articles` | لیست منتشرشده‌ها + meta صفحه‌بندی (#138) | — |
| GET | `/articles/{id}` | مشاهده + بازدید (draft = 404) | — |
| POST | `/articles` | ساخت draft (#69) | نقش author/admin |
| PUT | `/articles/{id}` | ویرایش + `publish=1` (#70) | Policy نویسنده/admin (#37) |
| DELETE | `/articles/{id}` | حذف منطقی (#147) | نویسنده/admin |
| POST | `/articles/{id}/comments` | ثبت دیدگاه pending (#60) | token |
| PATCH | `/comments/{id}/moderate` | تأیید/رد (#66) | فقط admin |
| POST | `/articles/{id}/like` | لایک (#61) | token |
| GET | `/admin/dashboard` | آمار (#55) | فقط admin |

## 🔬 سیستم‌های فایل زمینه که پیاده شدند

**مرحله ۱ — Core:** Routing #1 · Request #3 · Response #4 · Middleware #5 · Controller #6 · Container #7 · DI #8 · Lifecycle #14 · Service Provider (بوت در main.c) #18

**مرحله ۲ — Data:** Repository #128 · Validation #134 · Pagination #138 · Soft Delete #147

**مرحله ۳ — Security:** Authentication #21 · Authorization #22 · Login #23 · Register #24 · Token #28 · Role #35 · Permission #36 · Policy #37 · RateLimiter #39 · Audit/Logger #225

**مرحله ۴ — CMS:** Dashboard #55 · Article #57 · Comment #60 · Like #61 · Moderation #66 · Draft #69 · Publish #70 · Slug #72 · Notification #76 (via event→queue)

**پشتیبان مرحله ۵+:** Event #11 · Dispatcher #12 · Observer #13 · Queue #169 · Job #170 · Worker #171 · Retry #174 (هر job دفعه‌ی دوم موفق می‌شود)

## 🧪 سناریوی دمو (همه در demo-output.txt)

1. seed دو کاربر (author + admin)
2. خطاهای استاندارد: 401 بدون توکن، 401 رمز اشتباه، 422 ایمیل نامعتبر
3. register/login هر سه کاربر و ساخت token hex تصادفی
4. ساخت مقاله، 403 برای reader، 422 عنوان خالی، 404 برای draft
5. publish با Policy: ویرایش توسط غیرنویسنده = 403
6. دیدگاه pending → moderate فقط admin (سایرین 403) → لایک
7. soft-delete: DELETE با Policy، سپس 404 برای مقاله‌ی حذف‌شده
8. dashboard فقط admin، 404 مسیر ناشناخته
9. worker صف با retry، audit log کامل و فهرست سیستم‌های فعال

## 🔁 ادامه‌ی Development

- **مرحله ۵:** در `core.h` یک enum `JobType` و جدول هندلرهای job اضافه کنید (File Upload #151 نیازمند I/O باینری است — فصل ۱۶ README).
- **مرحله ۶:** مثل `cms.c` یک ماژول `commerce.c` با Cart/Order بسازید؛ همین الگو را کپی کنید.
- **مرحله ۸:** CacheStore با TTL در `App` (آرایه + زمان انقضا با `time()`).
- تست: برای هر handler یک تابع `test_*` در فایل جدا بسازید و در `main` صدا بزنید (assert روی status).
