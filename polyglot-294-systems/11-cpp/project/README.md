# minifw — مینی‌فریم‌ورک C++17 (فقط stdlib)

`minifw` یک مینی‌فریم‌ورک وب و یک **CMS کوچک** است که با C++17 و فقط کتابخانه استاندارد نوشته شده (بدون Boost یا هر وابستگی خارجی). هدف آن، پیاده‌سازی عملی سیستم‌های مرحله ۱ تا ۴ نقشه راه فایل زمینه است: هسته فریم‌ورک، لایه داده، احراز هویت/مجوزدهی و مدیریت محتوا — همه در حافظه (In-Memory) بدون دیتابیس واقعی.

## معماری

```
درخواست (Request)
   │
   ▼
Pipeline میدل‌ورها  ←  logging → rate-limit → auth
   │
   ▼
Router (#1)  ←  تطبیق متد + مسیر + پارامترهای {id}
   │
   ▼
Controller (مجرد → AuthController / ArticleController)   ←  سیمی‌کشی با Container/DI
   │
   ▼
CmsService (دامنه)  →  Policy (Role/Permission)  →  Repository (کلاس مجرد)
   │                        │
   ▼                        ▼
Event Bus (#11-13)        Exception → کد HTTP (#15): 401/403/404/422/429
   │
   ▼
Job Queue + Retry (#169/#170/#174)
```

کل جریان در `App::handle()` یک‌جا دیده می‌شود: درخواست از pipeline عبور می‌کند، به router می‌رسد، controller دامنه را صدا می‌زند و هر `HttpError` به پاسخ استاندارد HTTP تبدیل می‌شود.

## نقشه فایل‌ها

| فایل | مسئولیت |
|------|----------|
| `src/core.hpp / core.cpp` | مدل‌های Request/Response، کدهای status، سلسله‌مراتب Exception، Slug (#72)، Pagination (#138) |
| `src/logger.hpp` | RAII Logger با mutex + `ScopedTrace` (زمان‌سنج در مخرب) + Audit trail (#17-18) |
| `src/container.hpp` | Service Container (#7) و رجیستری تایپ-امن برای DI (#8) |
| `src/auth.hpp` | register/login/token (#21-25)، Role با enum class (#35)، Permission (#36)، RateLimiter (#39) |
| `src/validation.hpp` | Validator با قواعد required/minLength/isEmail/... → 422 (#134) |
| `src/repository.hpp` | Repository مجرد template (#128) + InMemoryRepository + SoftDelete (#147) + EventBus (#11-13) + JobQueue/Retry (#169-174) |
| `src/cms.hpp` | CmsService: Article/Comment/Like/Moderation + Policy (#37) |
| `src/http.hpp` | Router (#1) با پارامتر {id} + Pipeline و Middleware ها (#5) |
| `src/app.hpp` | Composition Root: سیمی‌کشی همه اجزا + ControllerBase مجرد (#6) + مدیریت خطا |
| `src/main.cpp` | دموی کامل CMS (خروجی = `demo-output.txt`) |
| `Makefile` | target های `all` / `run` / `demo` / `clean` |

## طرز اجرا

```bash
make            # کامپیل → bin/minifw (با -Wall -Wextra، بدون هشدار)
make run        # اجرا روی صفحه
make demo       # اجرا و ذخیره خروجی در demo-output.txt
make clean      # پاک‌سازی
```

پیش‌نیاز: `g++` نسخه ۹ به بالا (تست‌شده با g++ 14.2، استاندارد C++17).

## سناریوی دمو (`demo-output.txt`)

1. **register** دو کاربر (writer و admin) + نام تکراری → **409**
2. **login** هر دو کاربر → توکن نشست؛ رمز غلط → **401**
3. ساخت ۴ مقاله با **Slug** خودکار؛ عنوان کوتاه → **422** (Validation)
4. لیست مقالات با **Pagination** (۳ در صفحه)
5. `PUT /articles/{id}` — ویرایش توسط نویسنده‌ی خودش → 200؛ توکن نامعتبر → **401**
6. ثبت نظر روی مقاله (+ رویداد `comment.created`)؛ مقاله ناموجود → **404**
7. `PATCH /comments/{id}/moderate` — توسط نویسنده → **403** (فقط admin)؛ توسط مدیر → 200
8. `POST /articles/{id}/like` — بدون لاگین → **401**؛ با لاگین → 200
9. `GET /admin/dashboard` — نویسنده → **403**؛ مدیر → 200 (آمار کامل)
10. `DELETE /articles/{id}` با Policy (نویسنده یا admin) + **SoftDelete**
11. مسیر ناشناخته → **404**؛ ۶ تلاش پشت‌سرهم `/login` → **429** (RateLimiter، محافظت brute-force)
12. پردازش **Queue** با **Retry** (job «email:welcome» در تلاش سوم موفق)
13. در پایان: جدول لاگ همه‌ی درخواست‌ها (متد/مسیر/کد/زمان) + **audit trail** رویدادهای امنیتی + فهرست سیستم‌های فعال

## سیستم‌های پیاده‌شده از فایل زمینه

Routing#1 · Request#3 · Response#4 · Middleware#5 · Controller#6 · Container#7 · DI#8 · Event#11-13 · Exception#15 · Audit#17-18 · Auth#21-25 · Role#35 · Permission#36 · Policy#37 · RateLimiter#39 · Article#57 · Comment#60 · Like#61 · Moderation#66 · Slug#72 · Repository#128 · Validation#134 · Pagination#138 · SoftDelete#147 · Queue#169 · Job#170 · Retry#174 · Logger

## نکات طراحی C++ در این پروژه

- **RAII**: `ScopedTrace` در مخرب خودش زمان پردازش را لاگ می‌کند؛ هیچ `new/delete` دستی وجود ندارد.
- **Polymorphism واقعی**: `ControllerBase` کلاس مجرد است و کنترلرهای واقعی با `unique_ptr` در `App` نگه داشته می‌شوند؛ `Repository<T>` هم یک interface مجرد است که پیاده‌سازی آن بدون تغییر بقیه کد قابل تعویض است (تمرین ۵ README اصلی).
- **`std::function`**: همه‌ی handler ها، middleware ها و listener ها با `std::function` ساخته شده‌اند.
- **`enum class Role`**: نقش‌ها type-safe هستند و مجوزها در `set<string>` نگه داشته می‌شوند.
- **SoftDelete**: `DELETE` فقط پرچم `deleted` را می‌گذارد؛ `findById` و `findAll` حذف‌شده‌ها را برنمی‌گردانند.
