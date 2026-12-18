# 🚀 MiniFW-Lua — مینی‌فریم‌ورک CMS با Lua خالص

> MiniFW-Lua یک مینی‌فریم‌ورک تک‌فایلی است که الگوهای «فایل زمینه» (نقشه‌ی راه ۲۹۴ سیستم بک‌اند) را با ابزارهای بومی Lua — table، metatable، closure و pcall — و بدون هیچ کتابخانه‌ی خارجی پیاده می‌کند و با آن یک **CMS کوچک** (کاربر، مقاله، دیدگاه، مدیریت) با احراز هویت و نقش‌ها اجرا می‌شود.

## اجرا

```bash
lua project/minifw.lua
```

دموی end-to-end اجرا می‌شود، پاسخ‌ها چاپ و در `demo-output.txt` ذخیره می‌شود.

## معماری — اجزای MiniFW و نقش هرکدام

MiniFW یک table با `__index` است (الگوی کلاس Lua — فصل ۷ بسته) که همه‌ی اجزا را در خودش جمع کرده:

| جزء | نقش |
|------|------|
| `MiniFW` (metatable) | Application (#14): کلاس مرکزی؛ `MiniFW.new()` اپ را با seed مسیرها می‌سازد |
| `app_error(msg, status)` | Exception (#15): خطای tableی `{__err, msg, status}` برای پرتاب ساخت‌یافته |
| `MiniFW.routes` + `get/post/put/patch/delete` | Routing (#1): ثبت مسیر؛ تطبیق با pattern بومی Lua (`{id}` → `(%S+)`) |
| `auth_mw` | Middleware (#5): چک توکن `x-auth-token`، نبود → 401 |
| `ROLE_PERMS` + `can(user, perm)` | Role/Permission (#35-36): جدول مجوزهای نقش‌ها (gate) |
| `MiniFW:register/login/check` | Auth (#21-28): ثبت‌نام/ورود با توکن session (`os.time`-random) |
| `repos.articles` / `repos.comments` | Repository (#128): جدول items + next_id + trashed (Soft Delete #147) |
| `repo_create` / `repo_all` | قرارداد لایه داده: ساخت و پرس‌وجوی فیلتردار |
| `MiniFW:on/dispatch` | Event Dispatcher (#11-13): شنونده‌ها + wildcard `article.*` + audit |
| `MiniFW:log` | Logging (#225): لاگ ساخت‌یافته‌ی info/error |
| `MiniFW:handle` | Request lifecycle (#14/#15): تطبیق مسیر، pcall دور handler، تبدیل خطا به status |

## چرخه‌ی یک درخواست

`MiniFW:handle({method, path, headers, body})`:
1. روی `routes` پیمایش می‌کند و مسیر را با `path:match` تطبیق می‌دهد؛ پارامترهای `{id}` استخراج می‌شوند
2. handler داخل `pcall` اجرا می‌شود (همان try/catch بومی Lua)
3. موفق → نتیجه `{status, body}` + لاگ info؛ شکست tableی `__err` → پاسخ خطا با status آن؛ شکست دیگر → 500
4. مسیر ناشناخته → 404 + لاگ error

## جدول مسیرهای API دمو

| متد | مسیر | نیاز | توضیح |
|------|------|------|--------|
| GET | `/health` | — | سلامت اپلیکیشن |
| POST | `/login` | — | خروجی token (با pcall دور login) |
| POST | `/articles` | token + مجوز `article.create` | ساخت draft؛ عنوان < ۳ → 422 |
| POST | `/articles/{id}/publish` | token | انتشار — policy: نویسنده یا admin |
| GET | `/articles/{id}` | — | فقط published؛ draft → 404؛ افزایش views |
| POST | `/articles/{id}/comments` | token | ثبت دیدگاه (pending) |
| PATCH | `/comments/{id}/moderate` | مجوز `comment.moderate` | تأیید/رد؛ بی‌مجاز → 403 |

کدهای وضعیت دمو: **200** موفق، **401** بدون ورود، **403** مجوز ناکافی، **404** مسیر/موجودیت نایافته، **422** عنوان نامعتبر.

## سیستم‌های پیاده‌شده (از فایل زمینه)

| # | سیستم |
|----|--------|
| #1 | Routing (pattern بومی Lua + `{param}`) |
| #4 | Response (`{status, body}`) |
| #5 | Middleware (auth_mw + لایه‌ی policy داخل handlerها) |
| #7 | Container (الگوی جدول-closure؛ ساده در `examples/12`) |
| #11–#13 | Event Dispatcher + Listener + Observer (wildcard) |
| #14, #15 | Application Lifecycle + Exception Handler (pcall) |
| #21–#28 | Auth: register/login/token/session |
| #35–#38 | Role / Permission / Policy (جدول ROLE_PERMS + policy نویسنده) |
| #57–#66 | CMS: Article (draft/publish/views) + Comment + Moderation |
| #128 | Repository (In-Memory + فیلتر) |
| #147 | Soft Delete (جدول trashed) |
| #225 | Logging |
| #238 | Audit (تاریخچه‌ی رویدادها) |

## ساختار فایل پروژه

```
project/
├── README.md        ← همین فایل — معماری و مستندات
├── minifw.lua       ← کل فریم‌ورک + CMS + دمو (تک‌فایل، بدون کتابخانه)
└── demo-output.txt  ← خروجی آخرین اجرای دمو (تولیدشده توسط خود برنامه)
```

سورس به بخش‌های کامنت‌گذاری‌شده تقسیم شده (Errors → Application → Auth → Repository → Routing → Middleware → CMS handlers → Demo) و هر بخش با شماره‌ی سیستم فایل زمینه معرفی می‌شود؛ برای فهم یک سیستم، از بالای فایل به پایین بخوانید.
