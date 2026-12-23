# هسته ۴ — Code Quality (کیفیت کد)

> **راهنمای فارسی هستهٔ کیفیت کد — لینتر خانگی به سبک PHP_CodeSniffer / Laravel Pint**
>
> پروژهٔ همراه: **QCheck** — یک کیفیت‌سنج خط‌محور با قواعد PSR-12 و
> خروجی ساخت‌یافته برای CI (خط/قاعده/شدت + exit قاعده‌مند).

---

## ۱) چرا «کیفیت کد» یک هستهٔ مستقل است؟

کد را ۱۰ بار بیشتر «خوانده» می‌شود تا نوشته. قواعد کیفیت سه چیز می‌خرند:

1. **یکدستی تیم** — فایل‌های همه یک شکل باشند؛ بازبین PR دربارهٔ سبک بحث نکند
2. **زودترین بازخورد** — قبل از review انسانی، لینتر باگ‌های سبکی را می‌گیرد
3. **CI قابل اتکا** — با exit code می‌شود جلوی merge کد کثیف را گرفت

## ۲) طبقه‌بندی ابزارهای واقعی (و جای QCheck)

| ابزار | کار | معادل این هسته |
|---|---|---|
| **PHP_CodeSniffer (phpcs)** | استایل/بو (PSR-12) | QCheck دقیقاً همین‌جاست |
| **Laravel Pint** | phpcs + setهای آماده | قواعد نام‌گذاری/طول خط |
| **PHPStan / Psalm** | تحلیل تایپ ایستا | → هستهٔ ۵ (Code Scanner) |
| **PHP CS Fixer** | اصلاح خودکار | → هستهٔ ۶ (Generator) |

## ۳) مدل قواعد در QCheck

```php
enum Severity: int
{
    case Error   = 1;   // CI می‌شکند  (مثل var_dump در production)
    case Warning = 2;   // باید اصلاح شود (مثل اسم snake_case)
    case Info    = 3;   // پیشنهاد بهبود (مثل طول خط)
}
```

قواعد پیاده‌شده:

| قاعده | شدت | چرایی |
|---|---|---|
| `strict_types` | Warning | بدون آن coercion خاموش، باگ عددی |
| `debug_call` (var_dump/dd/print_r) | **Error** | نشت داده + مرگ performance |
| `method_naming` (snake_case) | Warning | PSR-12: متدها camelCase |
| `todo_comment` | Info | تعهد باز باید issue شود نه کامنت |
| `line_length` (>120) | Info | خوانایی + diff تمیز در PR |
| `trailing_whitespace` | Info | آلودگی git diff |

## ۴) اجرا

```bash
cd 04-code-quality
php demo.php
```

دمو `examples/messy.php` (کثیف‌عمدی) را می‌سنجد، گزارش شماره‌گذاری‌شده
می‌دهد و در پایان همان منطق CI را اجرا می‌کند:

```
✘ ERR  line    9 | debug_call   | فراخوانی دیباگ ...
⚠ WARN line    1 | strict_types | declare(strict_types=1) ندارد
نتیجهٔ CI: FAIL (Error وجود دارد)
```

## ۵) یک workflow واقعی که با همین ایده کار می‌کند

```yaml
# .github/workflows/lint.yml — با ابزارهای واقعی
- run: vendor/bin/pint --test          # استایل
- run: vendor/bin/phpstan analyse app   # تایپ‌ها
```

و **pre-commit** شخصی:

```bash
#!/usr/bin/env bash
# شماری از فایل‌های PHPِ تغییر‌یافته را بده به pint/phpcs
git diff --cached --name-only --diff-filter=ACM | grep '\.php$' \
  | xargs -r vendor/bin/pint --test -q || exit 1
```

## ۶) نکته‌های معماری QCheck

- **قاعده = متد خصوصی خالص** (`checkX(array $lines): array`) → افزودن قاعده
  یعنی افزودن یک متد بدون دست‌زدن به بقیه (Open/Closed).
- **Violation نامتغیر** با `format()` — مدل گزارش و ارائه جدا هستند؛
  می‌شود خروجی JSON/Checkstyle هم ساخت بدون تغییر قواعد.
- **passes() جدا از check()** — قضاوت CI از جمع‌آوری یافته جدا است.

## ۷) تمرین برای تو

- قاعدهٔ «متد بیش از ۴۰ خط» اضافه کن (می‌توانی به هستهٔ ۵ سر بزنی که با
  token درست‌تر انجام می‌شود).
- خروجی Checkstyle XML بنویس تا PHPStorm یافته‌ها را در خط نشان دهد.
- قاعدهٔ «فایل بدون declare» را به Error ارتقا بده و ببین CI دمو fail می‌شود.
