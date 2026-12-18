# 🚀 MiniFW-Python — مینی‌فریم‌ورک CMS با Python خالص

> MiniFW-Python یک مینی‌فریم‌ورک تک‌فایلی است که الگوهای «فایل زمینه» (نقشه‌ی راه ۲۹۴ سیستم بک‌اند) را بدون هیچ وابستگی خارجی — فقط stdlib — پیاده می‌کند و با آن یک **CMS کوچک** (کاربر، مقاله، دیدگاه، like) با احراز هویت، نقش‌ها و صف اجرا می‌شود.

## اجرا

```bash
python3 project/minifw.py
```

دموی end-to-end اجرا می‌شود، پاسخ‌ها چاپ و در `demo-output.txt` ذخیره می‌شود.

## معماری — اجزای MiniFW و نقش هرکدام

| جزء | نقش |
|------|------|
| `AppError` / `ValidationError` | سلسله‌مراتب خطاها (#15): هر خطا یک status HTTP دارد؛ Validation → 422 |
| `Container` | Service Container (#7): جدولی از factoryها؛ `bind` = نمونه‌ی جدید، `singleton` = یک نمونه |
| `EventBus` | Event Dispatcher (#11-13): `on(pattern, fn)` + wildcard `article.*` + audit log |
| `InMemoryRepo` | Repository (#128): create/find/all/update/delete + فیلتر/جستجو/مرتب‌سازی/صفحه‌بندی + Soft Delete (#147) |
| `AuthService` | Auth (#21-25): register/login با هش `salt+sha256`، توکن session در هدر `x-auth-token` |
| `can` / `gate` / `policy_*` | Authorization (#35-37): جدول مجوز نقش‌ها + policy نویسنده (editor فقط مقاله‌ی خودش) |
| `validate` / `RULES` | Validation (#134): ruleهای required/email/min/numeric/confirmed + errors bag |
| `Router` | Routing (#1): کامپایل الگوی `/path/{id}` به regex + پارامترها به handler |
| `Request` / `Response` | مدل‌های HTTP (#3/#4): `@dataclass Request` و `Response.json()` |
| `middleware` + `mw_logger/mw_auth/staff_guard` | Middleware (#5): زنجیره‌ی onion دور هر handler |
| `ArticleService` / `CommentService` | CMS (#57-66): منطق دامنه + dispatch رویدادها |
| `Queue` | Queue/Job/Retry (#169-174): job با retry تا ۳ بار + آمار ok/failed |
| `Application` | Application (#14) + Service Provider (#18): بوت، ثبت مسیرها، چرخه‌ی درخواست |

## چرخه‌ی یک درخواست

`Application.handle(req)`:
1. `Router.match` مسیر را پیدا می‌کند؛ نبود → `AppError(404)`
2. handler با middleware احاطه شده: `mw_logger → mw_auth → (staff_guard) → handler`
3. handler سرویس را صدا می‌زند؛ خطا به‌صورت `AppError` بالا می‌آید
4. `except AppError` پاسخ JSON با status مناسب می‌سازد (401/403/404/422؛ ناشناخته → 500)

## جدول مسیرهای API دمو

| متد | مسیر | نیاز | توضیح |
|------|------|------|--------|
| GET | `/health` | — | سلامت اپلیکیشن |
| POST | `/register` | — | ثبت‌نام + validate + job ایمیل در صف |
| POST | `/login` | — | خروجی token |
| GET | `/articles` | — | لیست published + صفحه‌بندی/جستجو (`?page=&q=`) |
| GET | `/articles/{id}` | — | خواندن مقاله‌ی published (افزایش views)؛ draft → 404 |
| POST | `/articles` | token | ساخت draft — مجوز `article.create` |
| PUT | `/articles/{id}` | token | ویرایش — policy نویسنده |
| DELETE | `/articles/{id}` | token | حذف نرم — policy نویسنده |
| POST | `/articles/{id}/publish` | token | انتشار — policy نویسنده یا admin |
| POST | `/articles/{id}/comments` | token | ثبت دیدگاه (pending) |
| GET | `/articles/{id}/comments` | — | فقط دیدگاه‌های approved |
| POST | `/articles/{id}/like` | token | لایک/آنلایک toggle |
| PATCH | `/comments/{id}/moderate` | staff | تأیید/رد دیدگاه |
| GET | `/admin/dashboard` | staff | آمار مقالات/دیدگاه‌ها/کاربران |

کدهای وضعیت دمو: **200** موفق، **401** بدون token، **403** مجوز ناکافی، **404** مسیر/موجودیت نایافته، **422** خطای اعتبارسنجی.

## سیستم‌های پیاده‌شده (از فایل زمینه)

| # | سیستم |
|----|--------|
| #1 | Routing (regex + `{param}`) |
| #3, #4 | Request / Response |
| #5 | Middleware Pipeline (onion) |
| #6 | Controller (handlerها) |
| #7, #8 | Service Container + DI |
| #11–#13 | Event Dispatcher + Listener + Observer (wildcard) |
| #14, #15, #16 | Application Lifecycle, Exception Handler, Error Handler |
| #18 | Service Provider (بوت در `_boot`) |
| #21–#28 | Auth: register/login/token/session |
| #35–#37 | Role / Permission / Policy |
| #39 | (تمرین) RateLimiter — بر پایه‌ی decorator-factory |
| #57–#72 | CMS: Article, Comment, Like, Moderation, Publish, Slug (`slugify`), Pagination |
| #128 | Repository (In-Memory + قرارداد) |
| #134 | Validation (rules + errors bag) |
| #138 | Pagination (page/per_page + meta) |
| #147 | Soft Delete |
| #169–#174 | Queue + Job + Retry + Failed-Jobs |
| #225 | Logging (لاگ اپلیکیشن) |

## ساختار فایل پروژه

```
project/
├── README.md        ← همین فایل — معماری و مستندات
├── minifw.py        ← کل فریم‌ورک + CMS + دمو (تک‌فایل، فقط stdlib)
└── demo-output.txt  ← خروجی آخرین اجرای دمو (تولیدشده توسط خود برنامه)
```

سورس به بخش‌های کامنت‌گذاری‌شده تقسیم شده (Errors → Container → Events → Repository → Auth → Validation → Routing/Middleware → CMS → Queue → Application → Demo) و هر بخش با شماره‌ی سیستم فایل زمینه معرفی می‌شود؛ برای فهم یک سیستم، از بالای فایل به پایین بخوانید.
