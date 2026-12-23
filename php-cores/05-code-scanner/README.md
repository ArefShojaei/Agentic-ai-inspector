# هسته ۵ — Code Scanner (اسکنر کد / تحلیل ایستا)

> **راهنمای فارسی هستهٔ اسکنر کد — تحلیل ساختاری با tokenizer واقعی PHP**
>
> پروژهٔ همراه: **TokenScanner** — اسکنر ایستا که با `token_get_all`
> جریان token می‌گیرد و مشکلات ساختاری/امنیتی را با شمارهٔ خط گزارش می‌کند؛
> همان چیزی که در سطح پایین داخل PHPStan و Psalm در حال کار است.

---

## ۱) اسکنر چه فرقی با لینتر (هستهٔ ۴) دارد؟

| | لینتر (هستهٔ ۴) | اسکنر (این هسته) |
|---|---|---|
| واحد تحلیل | سطرِ متن | **token** (قطعهٔ معنایی کد) |
| کانون | سبک و بو | ساختار و ریسک |
| مثال | طول خط، فاصلهٔ اضافی | superglobal، `eval`، return type ناقص |
| ابزار واقعی | phpcs / Pint | PHPStan / Psalm / DependencyMonkey |

نکتهٔ کلیدی: `eval('x')` داخل **کامنت** برای لینترِ regex یافتهٔ مثبت کاذب
است؛ برای اسکنرِ token-based هیچ نیست — چون کامنت به‌صورت `T_COMMENT`
یکپارچه tokenize می‌شود و هرگز به `T_STRING` تبدیل نمی‌شود.

## ۲) ردیاب‌های TokenScanner

| ردیاب | شدت | توضیح |
|---|---|---|
| `dangerous_call` | **Critical** (برای eval) | `eval/exec/system/shell_exec/passthru/unserialize` |
| `superglobal` | Warning | `$_GET/$_POST/...` — باید از طریق Request بروند |
| `global_keyword` | Warning | وضعیت پنهانی؛ چسبِ بی‌رحم معماری |
| `missing_return_type` | Warning | بعد از `)` پارامترها `:` نیست |
| `too_many_params` | Info | بیش از ۴ پارامتر → DTO |
| `long_method` | Info | بیش از ۴۰ خط → شکستن مسئولیت‌ها |

## ۳) قلب تکنیکی: چگونه امضا خوانده می‌شود؟

```php
$tokens = token_get_all($code);        // [[T_FUNCTION, 'function', 12], '(', ...]

// جریان امضای تابع:
// T_FUNCTION → (نام؟) → '(' params ')' → ':' return-type → '{'
//                                  ↑اینجا اگر ':' نبود = بدون return type
```

- پیمایش پرانتزها با **depth counting**: فقط T_VARIABLE های عمق اول شمرده
  می‌شوند (متغیرِ داخل آرایهٔ مقدار پیش‌فرض اشتباه شمرده نمی‌شود).
- طول متد: از `{` تا `}` متناظر با همان بشمارش عمق.

## ۴) اجرا

```bash
cd 05-code-scanner
php demo.php
```

خروجی مورد انتظار (از examples/target.php):

```
!! CRIT line 19 | dangerous_call        | eval() — اجرای کد پویا ...
?? WARN line  4 | missing_return_type   | find_users_by_filters() ...
?? WARN line 13 | superglobal           | $_GET مستقیم ...
-- INFO line  4 | too_many_params       | ۵ پارامتر — DTO بساز
...
```

## ۵) صعود به ابزارهای واقعی

این هسته «سطح ۱» تحلیل ایستاست. مسیر واقعی:

1. **PHPStan** — شروع از level 0 تا 10 (تایپ‌ها، dead code، union types).
   `composer require --dev phpstan/phpstan && vendor/bin/phpstan analyse app -l 5`
2. **Psalm** — مثل PHPStan + attribute `@psalm-*` + taint analysis
   (ردیابی جریان ورودی کاربر تا sink های خطرناک — رشد یافتهٔ همین
   ردیاب `dangerous_call` ما).
3. در پروژهٔ لاراول: `larastan` (نوآرکل کد لاراول را هم می‌فهمد).

## ۶) نکته‌های معماری TokenScanner

- **تک‌مسئولیتی:** هر ردیاب یک kind تولید می‌کند؛ افزودن ردیاب = افزودن
  یک `if` در scan() بدون دست‌زدن به بقیه.
- **findings مرتب‌شده بر خط** — گزارشی که انسان بتواند بالا-به-پایین دنبال کند.
- **config روی instance** (`$maxParams`, `$maxMethodLines`) — قواعدِ team تا
  team فرق دارند؛ hardcode نکن.

## ۷) تمرین برای تو

- ردیاب «متد private بی‌استفاده» بنویس: کل T_PRIVATE method های فایل را
  جمع کن و جست‌وجوی نامشان در کل token stream.
- خروجی SARIF (استاندارد GitHub Code Scanning) اضافه کن.
- با همین ایده یک «شمار پیچیدگی شعاعی» بساز: تعداد `if/for/while/case`
  در هر متد > ۷ → گزارش.
