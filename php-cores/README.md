# هسته‌های PHP ارشد — ۸ هسته با راهنمای فارسی، مثال و پروژه

> مجموعه‌ی ۸ هستهٔ آموزشی-عملی برای برنامه‌نویس ارشد PHP (نسخهٔ **PHP 8.3+**، سبک **لاراول‌محور**).
> هر پوشه: `README.md` فارسی (راهنمای کامل + نگاشت به لاراول) + `src/` (سورس مستقل) + `demo.php` (اجرای زنده).

| # | هسته | پروژهٔ همراه | چیزهایی که یاد می‌گیری |
|---|---|---|---|
| ۱ | [Programming Language](01-programming-language/) | کتابخانهٔ DTO/ValueObject | enum، readonly، match، Attribute + Reflection، json_validate |
| ۲ | [Network Tool](02-network-tool/) | Httpz — HTTP client فلوئنت | fluent API، Transport/Strategy، retry، Http::fake و assertSent |
| ۳ | [Architecture](03-architecture/) | MicroKernel — قلب MVC | Service Container، auto-wiring، Router، middleware pipeline، Repository |
| ۴ | [Code Quality](04-code-quality/) | QCheck — لینتر PSR-12 | قواعد کیفیت، شدت‌بندی، exit code برای CI، Pint/phpcs |
| ۵ | [Code Scanner](05-code-scanner/) | TokenScanner — تحلیل ایستا | token_get_all، ردیاب‌های امنیتی/ساختاری، PHPStan/Psalm |
| ۶ | [Code Generator](06-code-generator/) | Forge — artisan make | stub، placeholder، PSR-4، CLI واقعی `bin/make.php` |
| ۷ | [Design Patterns](07-design-patterns/) | PatternsBox — ۶ الگوی لاراولی | Singleton، Factory/Manager، Strategy، Observer، Decorator، Facade |
| ۸ | [Template Engine](08-template-engine/) | MiniBlade | کامپایل قالب به PHP، فرار XSS، کش کامپایل، @include |

## پیش‌نیازها

- PHP 8.3 یا بالاتر (`php -v`)
- اکستنشن‌های استاندارد (curl فقط برای هستهٔ ۲ در حالتِ واقعی)
- هیچ وابستگی Composer لازم نیست — همه‌چیز Pure PHP قابل اجراست

## اجرا

```bash
cd download/php-cores/01-programming-language   # هر پوشه
php demo.php                                    # دمو
```

هستهٔ ۶ CLI هم دارد:

```bash
cd 06-code-generator
php bin/make.php make:enum App\\Enums\\UserStatus
```

## نقشهٔ وابستگی مفهومی میان هسته‌ها

```
Programming Language ──(enum/readonly/Attribute)──> همهٔ هسته‌ها
Architecture ──(Container/Pipeline)──> Design Patterns (Facade/Manager)
Code Quality ──(قواعد)──> Code Scanner ──(تحلیل)──> CI
Code Generator ──(stub)──> Template Engine (قالبِ دیگر: قالبِ کد)
Network Tool ──(Transport fake)──> تست بدون شبکه (ایدهٔ Http::fake)
```

## جداول هم‌زمانی نگاشت به لاراول (خلاصه)

- هستهٔ ۲ ↔ `Illuminate\Http\Client` · هستهٔ ۳ ↔ `bootstrap/app.php` + `Kernel`
- هستهٔ ۴ ↔ Laravel Pint/phpcs · هستهٔ ۵ ↔ PHPStan/Psalm/Larastan
- هستهٔ ۶ ↔ `artisan make:*` · هستهٔ ۷ ↔ Container/Events/Facades
- هستهٔ ۸ ↔ `BladeCompiler` + `storage/framework/views`
