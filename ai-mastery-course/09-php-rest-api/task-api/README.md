# Task API — سیستم مدیریت تسک با PHP خالص

سورس کامل پروژه فصل ۹: یک REST API بدون هیچ وابستگی بیرونی — بدون Composer، بدون فریم‌ورک، بدون MySQL. فقط PHP 8 و SQLite. احراز هویت با JWT دستی (HS256)، دیتابیس با PDO، اعتبارسنجی سمت سرور و پاسخ‌های JSON یکدست.

## در این درس یاد می‌گیرید

- پروژه را در ۲ دقیقه اجرا کنید (جداول و داده نمونه خودکار ساخته می‌شوند)
- همه ۹ endpoint را با curl و پاسخ‌های واقعی تست کنید
- خطاهای رایج (دسترسی SQLite، 401، 422) را عیب‌یابی کنید

## اجرا در ۲ دقیقه

پیش‌نیازها: PHP 8 به بالا و افزونه `pdo_sqlite`. هر دو را یک‌جا چک کنید:

```bash
php -v                          # باید 8.x باشد
php -m | grep pdo_sqlite        # باید pdo_sqlite را چاپ کند
```

حالا از داخل همین پوشه (`task-api/`) سرور داخلی PHP را روشن کنید:

```bash
php -S localhost:8000 -t public
```

همین. در اولین درخواست، فایل `data/tasks.sqlite` ساخته می‌شود، جدول‌های `users` و `tasks` ایجاد و ۲ کاربر نمونه با ۶ تسک seed می‌شوند. برای توقف سرور، `Ctrl+C` بزنید.

**کاربران نمونه اولیه** (رمز هر دو `password123` است):

| ایمیل | رمز عبور | تسک‌های seed |
| --- | --- | --- |
| `sara@example.com` | `password123` | ۴ تسک (ids 1 تا 4) |
| `ali@example.com` | `password123` | ۲ تسک (ids 5 و 6) |

تنظیمات (کلید JWT، طول عمر توکن، مسیر دیتابیس) در [config/config.php](config/config.php) تعریف و از [`.env.example`](.env.example) قابل بازگذاری‌اند. در محیط عملیاتی حتماً `JWT_SECRET` قوی از متغیر محیطی بدهید.

## ساختار پوشه

```text
task-api/
├── public/            ← تنها پوشه قابل‌دسترس وب؛ نقطه ورود همه درخواست‌ها
│   └── index.php      ← فرانت کنترلر: autoload، جدول روت‌ها، مدیریت خطای سراسری
├── src/
│   ├── Core/          ← قلب فنی: Router، Request، Response، Database، Validator
│   ├── Http/          ← Jwt: امضا و وارسی توکن با HS256
│   ├── Middleware/    ← AuthMiddleware: نگهبان روت‌های محافظت‌شده
│   ├── Controllers/   ← منطق هر endpoint: Auth، Task، Health
│   └── Models/        ← کوئری‌های SQL: User، Task
├── config/            ← ثابت‌های پیکربندی از متغیرهای محیطی
├── data/              ← دیتابیس SQLite (خودکار ساخته می‌شود؛ در .gitignore)
├── .env.example       ← نمونه متغیرهای محیطی
└── .gitignore          ← data/ و .env هرگز کامیت نمی‌شوند
```

## مستندات endpointها

| متد و مسیر | احراز هویت | بدنه درخواست | پاسخ موفق | خطاهای مهم |
| --- | --- | --- | --- | --- |
| `GET /api/health` | خیر | — | `200` + وضعیت و زمان | — |
| `POST /api/register` | خیر | `name`, `email`, `password` | `201` + شیء `user` | `422` فرم بد / ایمیل تکراری |
| `POST /api/login` | خیر | `email`, `password` | `200` + `token` | `401` اعتبارنامه غلط، `422` فرم بد |
| `GET /api/me` | بله | — | `200` + شیء `user` | `401` توکن نیست/نامعتبر/منقضی |
| `GET /api/tasks` | بله | — (کوئری: `status`, `page`, `limit`) | `200` + `data` و `meta` | `400` مقدار status نامعتبر، `401` |
| `POST /api/tasks` | بله | `title`، اختیاری: `description`, `status` | `201` + شیء `task` | `422` عنوان نیست، `400` JSON خراب، `401` |
| `GET /api/tasks/{id}` | بله | — | `200` + شیء `task` | `404` تسک نیست یا مال شما نیست، `401` |
| `PUT /api/tasks/{id}` | بله | حداقل یکی از `title`, `description`, `status` | `200` + تسک به‌روزشده | `404`، `422`، `401` |
| `DELETE /api/tasks/{id}` | بله | — | `204` بدون بدنه | `404`، `401` |

نکته امنیتی مهم: اگر تسک مال کاربر دیگری باشد، همان `404` را می‌گیرید نه `403` — تا از وجود تسک با آن شناسه چیزی لو نرود. فرمت همه خطاها یکدست است: `{"error": {"code": "...", "message": "..."}}` و در `422` کلید `errors` خطاهای فیلد-به-فیلد را دارد.

## تست کامل با curl

همه خروجی‌های زیر واقعی و از اجرای همین پروژه روی دیتابیس تازه کپچر شده‌اند (مقدارهای زمانی مثل `time`، `token`، `created_at` و `updated_at` در اجرای شما متفاوت‌اند). سرور را روشن کنید و دنبال کنید.

### ۱) سلام سرویس — بدون احراز هویت

```bash
curl http://localhost:8000/api/health
```

```json
{"status":"ok","time":"2026-12-21T13:04:18+00:00","version":"1.0.0"}
```

`[HTTP 200]`

### ۲) ثبت‌نام — پاسخ 201

```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{"name":"رضا کریمی","email":"reza@example.com","password":"secret123"}'
```

```json
{"user":{"id":3,"name":"رضا کریمی","email":"reza@example.com","created_at":"2026-12-21 13:04:19"}}
```

`[HTTP 201]`

ایمیل تکراری همان ایمیل را دوباره بفرستید تا ببینید:

```json
{"error":{"code":"VALIDATION_ERROR","message":"Validation failed.","errors":{"email":["email is already registered."]}}}
```

`[HTTP 422]`

### ۳) ورود — دریافت توکن JWT

```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"sara@example.com","password":"password123"}'
```

```json
{"token":"eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJzdWIiOiIxIiwiZW1haWwiOiJzYXJhQGV4YW1wbGUuY29tIiwiaWF0IjoxNzk3ODU4MjU5LCJleHAiOjE3OTc4NjE4NTl9.iYFQ5Nz8o13qcgUtzS3WoURwQfylA8GRbay8VLC3fHE","token_type":"Bearer","expires_in":3600}
```

`[HTTP 200]`

توکن را در یک متغیر نگه دارید تا دستورهای بعدی خوانا بمانند:

```bash
TOKEN="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..."   # توکن خودتان را اینجا بگذارید
AUTH="Authorization: Bearer $TOKEN"
```

رمز غلط، همان `401` را با پیام مبهم (بدون لو دادن وجود کاربر) برمی‌گرداند:

```json
{"error":{"code":"UNAUTHORIZED","message":"Invalid email or password."}}
```

`[HTTP 401]`

### ۴) من کی‌ام؟ — اولین endpoint محافظت‌شده

```bash
curl http://localhost:8000/api/me -H "$AUTH"
```

```json
{"user":{"id":1,"name":"سارا محمدی","email":"sara@example.com","created_at":"2026-12-21 13:04:18"}}
```

`[HTTP 200]`

### ۵) فهرست تسک‌ها با فیلتر و صفحه‌بندی

```bash
curl "http://localhost:8000/api/tasks" -H "$AUTH"                        # همه (۴ تسک seed)
curl "http://localhost:8000/api/tasks?status=todo" -H "$AUTH"            # فقط todo (۲ تسک)
curl "http://localhost:8000/api/tasks?limit=2&page=2" -H "$AUTH"         # صفحه ۲ از ۲
```

پاسخ آخر (توجه: تسک‌ها جدیدترین اول هستند و `meta` صفحه‌بندی را توصیف می‌کند):

```json
{"data":[{"id":2,"title":"مرور کد فاز احراز هویت","description":"diff شاخه auth را با دوستت مرور کن","status":"todo","created_at":"2026-12-21 13:04:19","updated_at":"2026-12-21 13:04:19"},{"id":1,"title":"نوشتن مستندات API","description":"مستندات endpointهای تسک را کامل کن","status":"doing","created_at":"2026-12-21 13:04:19","updated_at":"2026-12-21 13:04:19"}],"meta":{"page":2,"limit":2,"total":4,"pages":2}}
```

`[HTTP 200]`

### ۶) ساخت تسک — پاسخ 201

```bash
curl -X POST http://localhost:8000/api/tasks \
  -H "$AUTH" -H "Content-Type: application/json" \
  -d '{"title":"بازبینی PR شماره ۴۲","description":"نظرات تیم بک‌اند را اعمال کن","status":"todo"}'
```

```json
{"task":{"id":7,"title":"بازبینی PR شماره ۴۲","description":"نظرات تیم بک‌اند را اعمال کن","status":"todo","created_at":"2026-12-21 13:04:19","updated_at":"2026-12-21 13:04:19"}}
```

`[HTTP 201]`

### ۷) یک تسک، ویرایش و حذف

```bash
curl http://localhost:8000/api/tasks/1 -H "$AUTH"                 # نمایش
curl -X PUT http://localhost:8000/api/tasks/1 -H "$AUTH" \
  -H "Content-Type: application/json" \
  -d '{"title":"نوشتن مستندات API نسخه ۲","status":"done"}'       # ویرایش جزئی
curl -X DELETE http://localhost:8000/api/tasks/7 -H "$AUTH"        # حذف
```

پاسخ ویرایش — فقط فیلدهای فرستاده‌شده عوض شده و `updated_at` تازه شده است:

```json
{"task":{"id":1,"title":"نوشتن مستندات API نسخه ۲","description":"مستندات endpointهای تسک را کامل کن","status":"done","created_at":"2026-12-21 13:04:19","updated_at":"2026-12-21 13:04:19"}}
```

`[HTTP 200]`

حذف موفق هیچ بدنه‌ای ندارد: `[HTTP 204]`. درخواست بعدیِ همان تسک:

```json
{"error":{"code":"NOT_FOUND","message":"Task not found."}}
```

`[HTTP 404]`

### ۸) ایزوله‌بودن داده کاربران

با توکن علی (کاربر seed دوم) سراغ تسک شماره ۱ (مال سارا) بروید:

```bash
curl -X POST http://localhost:8000/api/login -H "Content-Type: application/json" \
  -d '{"email":"ali@example.com","password":"password123"}'   # توکن علی
curl http://localhost:8000/api/tasks/1 -H "Authorization: Bearer <توکن علی>"
```

```json
{"error":{"code":"NOT_FOUND","message":"Task not found."}}
```

`[HTTP 404]`

### ۹) خطاها را عمداً تولید کنید

```bash
curl http://localhost:8000/api/tasks                                   # 401: توکن نیست
curl -X POST http://localhost:8000/api/tasks -H "$AUTH" \
  -H "Content-Type: application/json" -d '{"description":"بدون عنوان"}'   # 422: عنوان الزامی است
curl -X POST http://localhost:8000/api/tasks -H "$AUTH" \
  -H "Content-Type: application/json" -d '{"title": broken'             # 400: JSON خراب
curl -X PATCH http://localhost:8000/api/tasks/1 -H "$AUTH"              # 405 + هدر Allow: GET, PUT, DELETE
curl "http://localhost:8000/api/tasks?status=bogus" -H "$AUTH"          # 400: مقدار نامعتبر
```

پاسخ‌های واقعی به‌ترتیب:

```json
{"error":{"code":"UNAUTHORIZED","message":"Missing bearer token."}}                                              ← 401
{"error":{"code":"VALIDATION_ERROR","message":"Validation failed.","errors":{"title":["title is required."]}}}   ← 422
{"error":{"code":"BAD_REQUEST","message":"Invalid JSON body: Syntax error"}}                                     ← 400
{"error":{"code":"METHOD_NOT_ALLOWED","message":"Method not allowed."}}                                          ← 405
{"error":{"code":"BAD_REQUEST","message":"status must be one of: todo, doing, done."}}                           ← 400
```

## عیب‌یابی

**`SQLITE_CANTOPEN` یا خطای مجوز نوشتن در پوشه `data/`** — وب‌سرور باید بتواند پوشه بسازد و در آن بنویسد. راه‌حل سریع برای توسعه محلی: `mkdir -p data && chmod 775 data`. اگر PHP را با کاربر دیگری اجرا می‌کنید، مالکیت پوشه را هم درست کنید: `chown -R www-data:www-data data`.

**همه چیز `401` برمی‌گردد** — هدر را دقیقاً به شکل `Authorization: Bearer <token>` بفرستید (کلمه Bearer و فاصله، قبل از خودِ توکن). توکن منقضی شده پیام `Token expired.` می‌گیرد؛ دوباره login کنید. توکن دست‌کاری‌شده پیام `Invalid token: signature mismatch.` می‌گیرد.

**همه چیز `422` برمی‌گردد** — بدنه را با هدر `Content-Type: application/json` و به‌صورت JSON معتبر بفرستید؛ کلید `errors` در پاسخ دقیقاً می‌گوید هر فیلد چه مشکلی دارد.

**`404` روی همه مسیرها** — سرور را از داخل پوشه `task-api` با سوییچ `-t public` اجرا کرده‌اید؟ اگر پورت 8000 اشغال است (`Address already in use`)، پورت دیگری بدهید: `php -S localhost:8080 -t public`.

**می‌خواهم از صفر شروع کنم** — سرور را خاموش کنید، پوشه `data/` را پاک کنید و دوباره روشن کنید؛ همه‌چیز از نو seed می‌شود.

## تمرین

۱. با `?page=` فراتر از تعداد صفحات درخواست کنید (مثلاً `page=99`) و رفتار `data` و `meta` را ببینید؛ سپس طوری تغییرش دهید که کلاینت با `meta.pages` تشخیص دهد صفحه خالی است.
۲. یک endpoint جدید `GET /api/tasks/stats` بسازید که تعداد تسک‌های هر وضعیت را برای کاربر جاری برگرداند (فقط تغییر در `Router`، `TaskController` و `Task` لازم است).
۳. با `JWT_TTL=5` (ثانیه یا متغیر محیطی) یک توکن کوتاه‌عمر بسازید، ۶ ثانیه صبر کنید و پیام `Token expired.` را از پشت middleware ببینید.

## جمع‌بندی

یک REST API کامل و بدون وابستگی دارید که با `php -S` بالا می‌آید: احراز هویت JWT دستی، CRUD ایزوله به کاربر، فیلتر و صفحه‌بندی، اعتبارسنجی فیلد-به-فیلد و فرمت خطای یکدست. مسیر ادامه‌دادن — از rate limiting و refresh token تا Docker و migration — در [README فصل ۹](../README.md) توضیح داده شده است.
