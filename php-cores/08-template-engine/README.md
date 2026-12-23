# هسته ۸ — Template Engine (موتور قالب)

> **راهنمای فارسی هستهٔ موتور قالب — بازسازی کوچک Blade لاراول**
>
> پروژهٔ همراه: **MiniBlade** — کامپایلر قالب با `{{ }}` (فرار امن)،
> `{!! !!}` (خروجی خام)، `@if/@elseif/@else/@endif`، `@foreach`،
> `@include` بازگشتی و **کشِ کامپایل بر مبنای mtime** — همان معماری
> واقعی `Illuminate\View\Compilers\BladeCompiler`.

---

## ۱) ایدهٔ مرکزی: قالب = برنامهٔ PHP

موتور قالب «ترجمه‌گر» است، نه مفسر: هر قالب یک‌بار به کد PHP خام
کامپایل و در `cache/` ذخیره می‌شود؛ رندر بعدی فقط `include` است.

```
views/home.blade.php          ← قالب (قابل‌فهم برای طراح)
        │  Compiler::compileString      (فقط وقتی قالب عوض شده)
        ▼
cache/home.php                <?= htmlspecialchars($title) ?>
                              <?php foreach ($users as $user): ?>
                              ...
        │  Engine::render (extract + include)
        ▼
HTML نهایی
```

## ۲) دیکشنری MiniBlade

| سینتکس | کامپایل به | نکته |
|---|---|---|
| `{{ $x }}` | `htmlspecialchars($x, ENT_QUOTES)` | **پیش‌فرض امن** — XSS بسته می‌شود |
| `{!! $x !!}` | `<?= $x ?>` | فقط برای HTML ای که خودت ساختی |
| `{{-- نکته --}}` | حذف | کامنت به تولید نمی‌رسد |
| `@if (c)` … `@endif` | `<?php if (c): ?>` | فرم alternative syntax |
| `@foreach` … `@endforeach` | `<?php foreach (...): ?>` | — |
| `@include('p.footer', [...])` | رندر بازگشتی Engine | متغیرهای فعلی به‌ارث + اضافی |

## ۳) سه تصمیم امنیتی/عملکردی مهم

1. **فرار پیش‌فرض.** برعکسِ موتورهای قدیمی (Smarty قدیم)، خروجیِ
   پیش‌فرض `htmlspecialchars` با `ENT_QUOTES` است؛ خروجی خام باید
   صریح با `{!! !!}` بخواهد — پس «فراموش‌کردن امنیت» سخت‌تر می‌شود.
2. **کش با mtime.** قالب دوباره کامپایل نمی‌شود مگر فایلش عوض شده
   باشد (`filemtime` مقایسه می‌شود) — در دمو بخش ۴ تایمینگ را ببین.
3. **محدودهٔ متغیر بسته.** `extract($data, EXTR_SKIP)` — قالب فقط
   داده‌هایی می‌بیند که صاحب view صدا زده؛ `$__engine` تنها نمونهٔ
   تزریقی است (برای `@include`).

## ۴) اجرا

```bash
cd 08-template-engine
php demo.php
```

دمو: رندر کامل صفحهٔ فارسی RTL با جدول کاربران، تلاش XSS که فرار
داده شده (`&lt;script&gt;` در خروجی)، نمایش فایل کامپایل‌شده و تایمینگ
رندر دوم از کش.

## ۵) نگاشت به Blade واقعی

| MiniBlade | Blade |
|---|---|
| `Compiler` | `BladeCompiler` + `CompilerEngine` |
| `cache/` | `storage/framework/views` |
| `{{ $x }}` | `{{ $x }}` + `e()` helper |
| `@include` | `@include` + `@extends/@section` (تمرین!) |
| `viewsPath` | `view()->addNamespace()` / `View::finder` |

در لاراول قالب‌ها را با `view('home', $data)` صدا می‌زنی؛ کل زنجیرهٔ
(compile → cache → include) همان چیزی است که اینجا در ۲ کلاس دیدی.

## ۶) تمرین برای تو

- `@extends('layouts.app')` + `@section/@yield` را پیاده کن — راهنمایی:
  رندر layout با «محتوای بخش» به‌عنوان متغیر، بعد از یک پاسِ اول.
- `<x-alert>` کامپوننت‌ساز بسان Blade 10 با attributeها.
- موتور «بازیابی از خرابی کش» بنویس: اگر فایل کش corrupt بود، یک‌بار
  حذف و کامپایل مجدد (استراتژی `php artisan view:clear`).
