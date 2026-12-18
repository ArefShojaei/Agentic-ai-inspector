# 🚀 MiniFW (C#) — مینی‌فریم‌ورک CMS پیاده‌سازی‌شده با الگوهای فایل زمینه

> پروژه پایانی بسته‌ی C#: یک مینی‌فریم‌ورک کامل که سیستم‌های **مرحله ۱ تا ۴** نقشه‌ی راه فایل زمینه (سیستم.md) را پیاده‌سازی می‌کند — با معماری «هسته‌ای شبیه ASP.NET Core اما ساده‌تر و قابل‌درک‌تر»، فقط با stdlib و بدون هیچ وابستگی خارجی.

## ⚡ اجرا

```bash
cd project
dotnet run
```

خروجی: گزارش کامل یک سناریوی end-to-end (سلامت → ثبت‌نام → ورود → ساخت/ویرایش/انتشار مقاله → دیدگاه → بازبینی → لایک → داشبورد → حذف نرم → خطاها) + لاگ دسترسی هر درخواست + رویدادهای audit + پردازش صف Jobها + فهرست سیستم‌های فعال. همان خروجی در `demo-output.txt` هم ذخیره می‌شود (این فایل را برنامه‌ی دمو موقع هر اجرا از نو می‌نویسد).

وابستگی خارجی: **هیچ** — فقط .NET 9 SDK (`dotnet --version` باید 9.x باشد).

## 🏛️ معماری و نقشه‌ی فایل‌ها

```
project/
├── MiniFW.csproj            ← پروژه‌ی console (net9.0, Nullable فعال)
├── .env                     ← APP_ENV / APP_NAME (Environment#10)
├── demo-output.txt          ← خروجی تولیدشده‌ی آخرین اجرا
└── src/
    ├── Core.cs              ← namespace Mini.Core:
    │                            Config#9 + Env#10 (خواندن .env)
    │                            Request#3 + Response#4
    │                            HttpException#15 (401/403/404/422/500)
    │                            Container#7 + DI#8 (Bind/Singleton/Get — شبیه IServiceProvider)
    │                            Router#1 (مسیر دقیق + پارامتری {id})
    │                            Pipeline#5 (Middleware به سبک Onion: Use/Run)
    │                            Logger · RateLimiter#39 · Page<T>#138 · Validator#134
    ├── Auth.cs              ← namespace Mini.Auth:
    │                            User + Role#35 (enum) + Token#28 (شبیه‌سازی‌شده)
    │                            Permissions#36 (اکشن → حداقل نقش) + Policies#37 (نویسنده‌ی خودش)
    │                            AuthService: Register/Login/ByToken (Auth#21-25)
    ├── Cms.cs               ← namespace Mini.Cms:
    │                            Article#57 + Slug#72 + Draft/Publish
    │                            Comment#60 + Like#61 + Moderation#66
    │                            IRepository<T>#128 (درون‌حافظه‌ای) + SoftDelete#147
    │                            EventBus (Event#11-13) + JobQueue (Queue#169/Job#170/Retry#174)
    │                            CmsService (منطق + کوئری‌های LINQ داشبورد)
    ├── Controllers.cs       ← namespace Mini.Core.Controllers:
    │                            App.Bootstrap (Service Provider#18): ثبت همه‌ی مسیرها و Observerها
    │                            middlewareها: AccessLog → RateLimiter → Auth → Router
    │                            RequirePermission (401/403) + EnforcePolicy (Policy#37)
    │                            Handle: هندلر مرکزی exception (Lifecycle#14)
    └── Main.cs               ← بوت container + seed کاربران + سناریوی دمو + ذخیره‌ی demo-output.txt
```

## 📐 جریان یک درخواست (Lifecycle#14)

```
Request ──► Pipeline (Onion):
   1) AccessLog (زمان‌سنجی + ثبت متد/مسیر/وضعیت)
   2) RateLimiter#39 (سقف درخواست/ثانیه → 429)
   3) Auth (token → user، پرکردن req.UserId)
   4) Router#1 ──✗──► 404 HttpException
        │ ✓ (exact یا پارامتری {id})
        ▼
   Controller handler:
      RequirePermission (401 بدون token / 403 نقش ناکافی)
      → Validator#134 ──✗──► 422 با پیام فارسی
      → Policy#37 (نویسنده‌ی خودش؟) ──✗──► 403
      → Repository#128 / CmsService → EventBus#11-13 → JobQueue#169
        │
        ▼
   Response#4 (status + body) ──► AccessLog ثبت می‌شود ──► بازگشت
```

## 🌐 مسیرهای دمو

| مسیر | توضیح |
|------|-------|
| `GET /health` | سلامت سامانه |
| `POST /register` · `POST /login` | ثبت‌نام/ورود (422 اعتبارسنجی، 401 رمز غلط) |
| `GET /articles?page=N` | لیست مقاله‌های منتشرشده با صفحه‌بندی#138 |
| `POST /articles` | ساخت مقاله (فقط Editor+) — 401/403/422 |
| `PUT /articles/{id}` | ویرایش با Policy نویسنده — 403 غیرنویسنده |
| `DELETE /articles/{id}` | حذف نرم#147 با Policy نویسنده |
| `POST /articles/{id}/comments` | ثبت دیدگاه (فقط روی منتشرشده) |
| `PATCH /comments/{id}/moderate` | بازبینی دیدگاه — **فقط Admin** (403 برای Editor) |
| `POST /articles/{id}/like` | لایک toggle (404 مقاله‌ی ناموجود) |
| `GET /admin/dashboard` | داشبورد LINQ — **فقط Admin** |
| مسیر ناشناخته | 404 با پیام فارسی |

## ✅ سیستم‌های فایل زمینه که پیاده شده‌اند

Routing#1 · Request#3 · Response#4 · Middleware#5 · Controller#6 · Container#7 · DI#8 · Config#9 · Env#10 · Event#11 · Dispatcher#12 · Observer#13 · Lifecycle#14 · Exception#15 · ServiceProvider#18 · Auth#21-25 · Token#28 · Role#35 · Permission#36 · Policy#37 · RateLimiter#39 · Article#57 · Slug#72 · Draft/Publish#69-70 · Comment#60 · Like#61 · Moderation#66 · Repository#128 · Validation#134 · Pagination#138 · SoftDelete#147 · Queue#169 · Job#170 · Retry#174 · Logger/Audit

(فهرست کامل با توضیح یک‌خطی، در انتهای خروجی دمو چاپ می‌شود.)

## 🎓 این پروژه چکیده‌ی کدام درس‌هاست؟

- Dictionary و pattern matching → Router (درس ۷ و ۱۹)
- generic ها و interface → IRepository&lt;T&gt; (درس ۱۱ و ۱۳ و ۲۲)
- event/delegate → EventBus و Observerهای audit (درس ۱۴)
- LINQ → کوئری‌های داشبورد و صفحه‌بندی (درس ۱۶)
- Func composition → Pipeline میانی (درس ۱۵ و ۱۹)
- exception سفارشی → HttpException و 401/403/404/422 (درس ۱۷)
- record و with → مدل‌های تغییرناپذیر + SoftDelete (درس ۱۲)

> ⚠️ برای «تولید» به‌جای این ساختار آموزشی، از ASP.NET Core (Router/Pipeline/DI واقعی) و EF Core (Repository/SoftDelete دائمی) استفاده کنید؛ معماری و نام‌گذاری همین پروژه عمداً شبیه آن ابزارها انتخاب شده تا انتقال دانش ساده باشد.
