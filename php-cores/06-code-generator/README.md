# هسته ۶ — Code Generator (مولد کد)

> **راهنمای فارسی هستهٔ مولد کد — بازسازی ایدهٔ `artisan make:*` در ۱ فایل**
>
> پروژهٔ همراه: **Forge** — موتور تولید کد از قالب (stub) با جایگزینی
> placeholder، محاسبهٔ namespace/mسیر PSR-4 و CLI واقعی `bin/make.php`.

---

## ۱) مولد کد چرا یک هستهٔ جداست؟

- **تکرار صفر**: هر Service/Controller/Enum یک اسکلت استاندارد دارد؛
  ۳۰ ثانیه‌ی هر بارِ ساختنِ دستی × ۵۰۰ فایل = روزها کار.
- **یکدستی غیرقابل مذاکره**: قالب یک‌بار اصلاح می‌شود، همهٔ فایل‌های
  آینده همان‌طور ساخته می‌شوند (نمونه: افزودن `declare(strict_types=1)`
  به stub → کل تیم از فردا strict می‌نویسند).
- **همان مکانیزم برای ابزارهای بالغ‌تر**: API client generator،
  migration از DB موجود، DTO از OpenAPI — همه «stub + جایگزینی + نوشتن».

## ۲) چرخهٔ کار Forge

```
php bin/make.php make:service App\Services\InvoiceService
        │
        ▼
   stubs/service.stub            {{namespace}} {{class}}
        │  str_replace
        ▼
   متن نهایی + namespace محاسبه‌شده از PSR-4
        │  file_put_contents + mkdir بازگشتی
        ▼
   sandbox/App/Services/InvoiceService.php
```

قاعدهٔ PSR-4 همان چیزی است که Composer autoload از آن استفاده می‌کند:
`App\Services\PaymentService → app/Services/PaymentService.php`

## ۳) قلب تکنیکی (از src/Forge.php)

```php
// جایگزینی متغیرها
foreach ($vars as $key => $value) {
    $content = str_replace('{{' . $key . '}}', $value, $content);
}

// placeholder جا‌مانده = خطای صریح، نه فایل ناقص خاموش
if (preg_match('/\{\{(\w+)\}\}/', $content, $m) === 1) {
    throw new InvalidArgumentException("متغیر «{$m[1]}» مقدار نگرفته است");
}
```

دو تصمیم طراحی مهم:
1. **باقی‌ماندن placeholder خطا می‌گیرد** — کد تولیدیِ نیمه‌کارراحت
   نمی‌رود داخل پروژه.
2. **بازنویسی ممنوع** — اگر فایل موجود بود Exception؛ overwrite نکردنِ
   پیش‌فرض همان رفتار artisan است (`-f` برای override می‌خواهد).

## ۴) استفاده

```bash
cd 06-code-generator
php demo.php                                  # دمو برنامه‌نویسی‌شده
php bin/make.php make:enum App\\Enums\\UserStatus        # CLI واقعی
php bin/make.php make:controller App\\Http\\Controllers\\OrderController
```

خروجی دمو: فایل `sandbox/App/Services/InvoiceService.php` تولید و چاپ
می‌شود، سپس controller تولید می‌شود و در پایان رفتار خطای placeholder ناقص.

## ۵) نگاشت به لاراول

| Forge | Laravel |
|---|---|
| `stubs/*.stub` | `vendor/laravel/framework/src/Illuminate/Routing/Stubs` |
| `bin/make.php` | `artisan` + `GeneratorCommand` |
| `pathFor()` | `GeneratorCommand::getPath($rootNamespace)` |
| پیام INFO | `INFO Controller [...] created successfully.` |

`artisan make:model -c -m --test` فقط **composer همان با flags های
domain-specific** است — یعنی یک فِلگ روی «هم‌تولیدی» قالب‌های مرتبط.

## ۶) تمرین برای تو

- فلگ `--force` برای بازنویسی اضافه کن (همان `-f` لاراول).
- قالب `migration.stub` بساز که نام کلاس را `CreateOrdersTable` از
  `orders` استخراج کند با تبدیل snake_case → StudlyCase.
- بعد از تولید، خروجی را به `QCheck` (هستهٔ ۴) بده تا مطمئن شوی کدِ
  تولیدشده خودش قواعد را رعایت می‌کند — «کیفیتِ مولد، کیفیتِ تیم».
