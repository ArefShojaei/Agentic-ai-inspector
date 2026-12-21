# CLAUDE.md — Project Guide for AI Tools / راهنمای پروژه برای ابزارهای هوش مصنوعی

> The same content in `AGENTS.md` makes the guide work across multiple tools.
> همین محتوا در فایل `AGENTS.md` راهنما را برای چند ابزار همزمان کار می‌کند.

## Commands / دستورات

- Run dev server / اجرای سرور توسعه: `php -S localhost:8000 -t public`
- Syntax check / بررسی سینتکس: `php -l src/Core/App.php`
- Reset database / بازسازی دیتابیس: delete `storage/db.sqlite` and reload the page / فایل `storage/db.sqlite` را پاک کنید و صفحه را رفرش کنید

## Project Rules / قواعد پروژه

- Mini MVC with zero external dependencies; no Composer, no framework.
- مینی MVC بدون هیچ وابستگی بیرونی؛ بدون Composer و بدون فریم‌ورک.
- PSR-4 autoloading: `App\` maps to `src/` (`App\Core\App` → `src/Core/App.php`).
- اتولود PSR-4: کلاس‌های `App\` به پوشه `src/` نگاشت می‌شوند.
- Escape every dynamic output in views with `e()`.
- هر خروجی پویا در ویوها باید از `e()` عبور کند.
- PDO SQLite only; error mode must stay `ERRMODE_EXCEPTION`; always prepared statements for queries with parameters.
- فقط PDO با SQLite؛ حالت خطا همیشه exception بماند؛ کوئری پارامتری همیشه با دستور آماده.
- All settings come from `getenv()` with defaults in `config/config.php`; never hardcode credentials.
- همه تنظیمات از `getenv()` با مقدار پیش‌فرض در `config/config.php` است؛ هرگز اعتبارنامه را هاردکد نکن.
- New pages: add a route in `config/routes.php`, a controller method, a view file. Nothing else.
- صفحه جدید: یک ردیف در `config/routes.php`، یک متد کنترلر، یک فایل ویو. همین.
- PHP comments are bilingual: English line first, Persian line second.
- کامنت‌های PHP دوزبانه است: اول خط انگلیسی، بعد خط فارسی.

## Structure / ساختار

- `public/` — web root: `index.php` (front controller), `.htaccess`, assets
- `config/` — `config.php`, `routes.php`
- `src/Core/` — `App` (kernel), `Database` (PDO singleton)
- `src/Controllers/`, `src/Models/` — request handling and data access
- `views/` — templates: `layouts/`, `home/`, `products/`
- `storage/` — runtime data (gitignored)

## Definition of Done / تعریف تمام‌شدن کار

- After changes, run the dev server and check `/`, `/products`, `/products/1`.
- بعد از هر تغییر، سرور را اجرا کن و این سه مسیر را بررسی کن.
