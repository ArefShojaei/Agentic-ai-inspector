# هسته ۱ — Programming Language (عمق زبان PHP)

> **راهنمای فارسی هستهٔ زبان برنامه‌نویسی — PHP 8.3+**
>
> این هسته «زبان به‌عنوان ابزار» را مدل می‌کند: تایپ‌های مدرن، immutability،
> Attribute ها، expressionهای جدید و مدیریت خطا. پروژهٔ همراه یک
> **کتابخانهٔ کوچک DTO/ValueObject با اعتبارسنجی مبتنی بر Attribute** است —
> همان چیزی که قلب لاراول (Validation، Enums، readonly) را می‌سازد.

---

## ۱) این هسته چه چیزی را مدل می‌کند؟

| مفهوم | در این پروژه | معادل در Laravel |
|---|---|---|
| Enum (شمارش) | `OrderStatus`, `Role` | Enum Casting در Eloquent، `Job` status ها |
| `readonly` class | `Money` | پراپرتی‌های readonly در Service ها |
| Property Promotion | سازندهٔ `Money` | تقریباً همهٔ کلاس‌های مدرن Laravel |
| `match` expression | `canTransitionTo()`, `label()` | کدهای داخل Laravel core |
| Attribute + Reflection | `#[Rule]`, `AttributeValidator` | `#[Route]`, `#[Validate]`, صفات مشاوره‌ای |
| ثابت تایپ‌دار (8.3) | `const int MAX_TRANSITIONS_PER_DAY` | `public const int` در کلاس‌های لاراول ۱۱ |
| `json_validate()` (8.3) | در `demo.php` | اعتبارسنجی ورودی JSON در پرچم‌های API |

---

## ۲) ویژگی‌های کلیدی PHP 8.3 استفاده‌شده در این هسته

```php
// Enum با مقدار پشتیبان + رفتار (اگر enum فقط «لیست» باشد ارزش کمی دارد)
enum OrderStatus: string
{
    case Pending = 'pending';
    // ...
    public function canTransitionTo(self $next): bool
    {
        return match ($this) {                 // expression match بدون break
            self::Pending => in_array($next, [self::Paid, self::Cancelled], true),
            // ...
        };
    }
}

// کلاس readonly: پس از ساخت، هیچ پراپرتی‌ای قابل تغییر نیست
final readonly class Money implements Stringable
{
    public function __construct(
        public int $cents,                     // Property Promotion
        public Currency $currency = Currency::IRR,
    ) {}
}

// Attribute که با Reflection خوانده می‌شود
#[Attribute(Attribute::TARGET_PROPERTY)]
final class Rule
{
    public function __construct(
        public readonly ?string $pattern = null,
        public readonly ?int $min = null,
    ) {}
}

// DTO با تزریق قواعد داخل امضای سازنده
final class CreateUserDto
{
    public function __construct(
        #[Rule(pattern: '/^[a-z0-9_-]+$/', min: 3, max: 20)]
        public readonly string $username,
        // ...
    ) {}
}
```

### چرا این سبک «لاراولی» است؟
- **Laravel 11+** خودش از همین‌ها استفاده می‌کند: `lluminate\Support\Stringable`
  با fluent methods، `readonly` در DTO های داخلی، و صفت‌های PHP
  (`#[Validate]`, `#[ModelUrl]` و…) دقیقاً با همین مکانیزم Reflection کار می‌کنند.
- پراپرتی‌های **promoted** حجم کلاس را نصف می‌کنند — سبک همهٔ کلاس‌های جدید لاراول.

---

## ۳) ساختار پروژه

```
01-programming-language/
├── README.md            ← همین راهنما
├── demo.php             ← اسکریپت اجرای دمو
└── src/
    ├── Enums.php         ← OrderStatus / Currency / Role + match + typed const
    ├── ValueObjects.php  ← readonly Money + #[Rule] Attribute
    └── Dto.php           ← CreateUserDto + AttributeValidator (Reflection)
```

## ۴) نحوهٔ اجرا

```bash
cd 01-programming-language
php demo.php
```

خروجی مورد انتظار: برچسب فارسی وضعیت سفارش، جمع فاکتور Money،
لیست خطاهای اعتبارسنجی DTO، نتیجهٔ `json_validate()` و Closure ساخته‌شده با
`(...)`.

---

## ۵) نکات معماری که باید در ذهنت بماند

1. **enum پیش از ثابت‌های رشته‌ای.** رشتهٔ `'paid'` در ۱۰۰ نقطهٔ کد یعنی
   جای تایپو، باگ خاموش. `OrderStatus::Paid` یعنی فقط همان حالت.
2. **readonly یعنی طراحی بدون غافلگیری.** آبجکتی که بعد از ساخت تغییر نمی‌کند،
   در چند thread / چند request / چند لایه امن رد و بدل می‌شود.
3. **Attribute = دکلراتیو کردن رفتار.** به‌جای فراخوانی دستی validator در
   ۵۰ کنترلر، قاعده را روی خود فیلد می‌نویسی — همان کار `#[Validate]` لاراول.
4. **match نه switch.** بدون `break`، بدون fall-through، و اجبار به پوشش کامل
   وقتی بازگشت `self` تایپ‌دار است.
5. **Money را هرگز با float نگه ندار.** کوچک‌ترین واحد (ریال/سنت) + int
   فقط راه درست است؛ گرد کردن float باگ مالی تولید می‌کند.

## ۶) تمرین برای تو

- یک `PaymentMethod: enum` بساز با متد `feePercent(): float`.
- به `Money` متد `split(int $parts): array` اضافه کن که مبلغ را **بداز دست**
   بین چند نفر تقسیم کند (قاعدهٔ باقیمانده: سهم آخرین نفر).
- `AttributeValidator` را طوری گسترش بده که قاعدهٔ `enum: Role` را هم بفهمد.
