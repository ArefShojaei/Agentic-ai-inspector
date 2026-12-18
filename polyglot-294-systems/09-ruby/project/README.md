# 🚀 MiniFW-Ruby — مینی‌فریم‌ورک CMS با DSL روبی

> MiniFW-Ruby یک مینی‌فریم‌ورک تک‌فایلی است که الگوهای «فایل زمینه» (نقشه‌ی راه ۲۹۴ سیستم بک‌اند) را با Ruby خالص و بدون هیچ gem پیاده می‌کند و با آن یک **CMS کوچک** (کاربر، مقاله، دیدگاه، مدیریت) با احراز هویت، نقش‌ها و رویدادها اجرا می‌شود. ویژگی متمایزش این است که مسیرها با **DSL واقعی روبی** تعریف می‌شوند: `@router.post "/articles/:id/publish" do |ctx| ... end` — همان حسی که در Sinatra/Rails می‌گیرید.

## اجرا

```bash
ruby project/minifw.rb
```

دموی end-to-end اجرا می‌شود، پاسخ‌ها چاپ و در `demo-output.txt` ذخیره می‌شود.

## معماری — اجزای MiniFW و نقش هرکدام

| جزء | نقش |
|------|------|
| `AppError` | Exception (#15): خطای استاندارد با `status` HTTP (401/403/404/...) |
| `Container` | Service Container (#7) + DI (#8): `register(key, singleton:) { }` — resolve خودِ container را به block پاس می‌دهد |
| `EventBus` | Event Dispatcher (#11-13): `on(pattern)` + wildcard `article.*` + audit با timestamp (#238) |
| `InMemoryRepo` | Repository (#128): create/find/all/update/delete + فیلتر/مرتب‌سازی/صفحه‌بندی + Soft Delete (#147) |
| `ROLE_PERMS` + `can?` | Role/Permission (#35-36): مجوزهای Symbol (`:article_create`) — gate |
| `AuthService` | Auth (#21-25): register/login با توکن session در هدر `x-auth-token` |
| `Router` (DSL) | Routing (#1): `define_method` متدهای get/post/put/patch/delete را می‌سازد؛ تطبیق سگمنتی `:param` |
| `ArticleService` / `CommentService` | CMS (#57-66): منطق دامنه + رویدادها (create/publish/read/approve) + `slugify` (#72) |
| `Application` | Application (#14) + Service Provider (#18): ثبت سرویس‌ها در container، مسیرها و listenerها |
| `require_user` | Middleware auth به‌صورت متد (#5/#21): چک توکن، نبود → AppError 401 |
| `handle` | Request lifecycle (#14/#15): rescue سلسله‌مراتبی → پاسخ JSON با status |

## چرخه‌ی یک درخواست

`Application.handle({method:, path:, headers:, body:})`:
1. `Router.match` مسیر را (بدون query string) تطبیق می‌دهد؛ نبود → `AppError(404)`
2. context `{params, query, body, headers}` ساخته و handler (block) صدا زده می‌شود
3. مسیرهای محافظت‌شده ابتدا `require_user` را صدا می‌زنند (توکن → user یا 401) و بعد مجوز/سیاست چک می‌شود
4. `rescue AppError` پاسخ با status آن و `rescue StandardError` پاسخ 500 می‌سازد؛ همه‌چیز در `@logs` ثبت می‌شود

## جدول مسیرهای API دمو

| متد | مسیر | نیاز | توضیح |
|------|------|------|--------|
| GET | `/health` | — | سلامت اپلیکیشن |
| POST | `/register` | — | ثبت‌نام کاربر تازه |
| POST | `/login` | — | خروجی token |
| GET | `/articles` | — | لیست published، صفحه‌بندی (`?page=`)، جدیدترین اول |
| GET | `/articles/:id` | — | خواندن published (افزایش views)؛ draft → 404 |
| POST | `/articles` | token + مجوز `:article_create` | ساخت draft |
| POST | `/articles/:id/publish` | token | انتشار — policy: نویسنده یا admin |
| POST | `/articles/:id/comments` | token | ثبت دیدگاه (pending) |
| GET | `/articles/:id/comments` | — | فقط دیدگاه‌های approved |
| PATCH | `/comments/:id/moderate` | مجوز `:comment_moderate` | تأیید/رد؛ بی‌مجاز → 403 |

کدهای وضعیت دمو: **200** موفق، **401** بدون توکن، **403** مجوز ناکافی، **404** مسیر/موجودیت نایافته.

## سیستم‌های پیاده‌شده (از فایل زمینه)

| # | سیستم |
|----|--------|
| #1 | Routing (DSL با `define_method` + `:param`) |
| #5 | Middleware (لایه‌ی auth + الگوی Pipeline در `examples/14`) |
| #7, #8 | Service Container + DI (block + `singleton:`) |
| #11–#13 | Event Dispatcher + Listener + Observer (wildcard `article.*`) |
| #14, #15, #16 | Application Lifecycle, Exception Handler, Error Handler (rescue سلسله‌مراتبی) |
| #18 | Service Provider (`register_services` + `define_routes` + `listen_events`) |
| #21–#28 | Auth: register/login/token/session |
| #35–#37 | Role / Permission / Policy (Symbol + policy نویسنده در publish) |
| #57–#66 | CMS: Article (draft/publish/views) + Comment + Moderation |
| #72 | Slug (`ArticleService.slugify`) |
| #128 | Repository (In-Memory + فیلتر/صفحه‌بندی) |
| #134 | Validation (pattern در تمرین‌ها + چک‌های handlerها) |
| #138 | Pagination (`page/per_page` + meta در `InMemoryRepo#all`) |
| #147 | Soft Delete (جدول `@trashed`) |
| #225 | Logging |
| #238 | Audit (رویدادها با timestamp) |

## ساختار فایل پروژه

```
project/
├── README.md        ← همین فایل — معماری و مستندات
├── minifw.rb         ← کل فریم‌ورک + CMS + دمو (تک‌فایل، بدون gem)
└── demo-output.txt   ← خروجی آخرین اجرای دمو (تولیدشده توسط خود برنامه)
```

سورس به بخش‌های کامنت‌گذاری‌شده تقسیم شده (Errors → Container → Events → Repository → Auth → Router → CMS Services → Application → Demo) و هر بخش با شماره‌ی سیستم فایل زمینه معرفی می‌شود؛ برای فهم یک سیستم، از بالای فایل به پایین بخوانید.
