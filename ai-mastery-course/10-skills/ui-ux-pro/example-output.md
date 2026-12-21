[← بازگشت به فصل ۱۰](../README.md) | [اسکیل: ui-ux-pro](SKILL.md)

نمونه خروجی اسکیل ui-ux-pro در حالت بازخورد — این خروجی از ساختار بازخورد اسکیل (سه سطح شدت، هر نکته با چهار جزء) پیروی کرده است.

## ورودی: فرم ثبت‌نام فعلی

کاربر این فرم را داده و خواسته «ببین چی باتشه»:

```html
<form action="/register" method="post" dir="rtl" style="width: 320px">
  <input type="text" name="name" placeholder="نام" style="margin-bottom: 6px">
  <input type="email" name="email" placeholder="ایمیل" style="margin-bottom: 10px">
  <input type="password" name="password" placeholder="رمز عبور" style="margin-bottom: 13px">
  <button type="submit"
          style="background: #fbbf24; color: #ffffff; border: none;
                 padding: 10px 8px; width: 100%">ثبت‌نام</button>
</form>
```

## بازخورد ساختاریافته

### ۱. نکات حیاتی

**متن دکمه ثبت‌نام در شرایط واقعی خوانده نمی‌شود.**

- **مشکل:** دکمه با `background: #fbbf24` و `color: #ffffff` — متن سفید روی زرد روشن.
- **چرا مشکل است:** استاندارد WCAG سطح AA برای متن معمولی کنتراست حداقل ۴.۵ به ۱ می‌خواهد؛ این ترکیب حتی به نصف آن هم نمی‌رسد. کاربر در نور روز یا روی نمایشگر کم‌کیفیت، متن دکمه را نمی‌خواند و همین «خوانده‌نشدن» به «ثبت‌نام کار نمی‌کند» ترجمه می‌شود. کاربرِ موبایل در آفتاب، اولین قربانی است.
- **راه‌حل مشخص:** پس‌زمینه تیره با متن سفید؛ یا اگر برند روی زرد اصرار دارد، متن تیره روی زرد. کد:

```css
/* White on deep blue passes AA for normal text
   متن سفید روی آبی تیره از حداقل AA عبور می‌کند */
.btn-primary {
  background: #1d4ed8;
  color: #ffffff;
}
```

### ۲. نکات مهم

**فیلدها نه برچسب دارند، نه حالت فوکوس.**

- **مشکل:** هر فیلد فقط `placeholder` دارد؛ هیچ `label` واقعی وجود ندارد و در CSS هم هیچ قاعده‌ای برای `:focus` تعریف نشده.
- **چرا مشکل است:** اولاً placeholder با اولین حرف تایپ‌شده محو می‌شود و کاربر زمینه فیلد را از دست می‌دهد — دقیقاً همان چیزی که اصل «شناخت به‌جای یادآوری» می‌کوشد جلویش را بگیرد. ثانیاً کاربری که با کیبورد (Tab) فرم را پر می‌کند، هیچ سرنخی ندارد الان کدام فیلد فعال است. برچسب، دسترس‌پذیری صفحه را هم بالا می‌برد: صفحه‌خوان‌ها placeholder را نام فیلد نمی‌خوانند.
- **راه‌حل مشخص:** برای هر فیلد یک `label` با `for` و `id`؛ و outline واضح روی `:focus-visible`. کد:

```html
<div class="field">
  <label for="name">نام</label>
  <input id="name" name="name" type="text" autocomplete="name">
</div>
```

```css
/* Keyboard focus must always be visible
   فوکوس کیبورد باید همیشه دیده شود */
input:focus-visible {
  outline: 2px solid #1d4ed8;
  outline-offset: 2px;
}
```

### ۳. نکات بهبود

**فاصله‌ها قانون ندارند.**

- **مشکل:** فاصله عمودی بین فیلدها ۶ و ۱۰ و ۱۳ پیکسل است؛ پدینگ دکمه هم ۱۰ و ۸.
- **چرا مشکل است:** چشم کاربر، ریتم بصری را نمی‌گیرد و فرم «شلخته» به نظر می‌رسد حتی اگر همه اجزایش سالم باشند. اصل یکدستی درباره رفتار است و درباره فاصله‌ها هم صادق است: فاصله‌های بدون قانون، قانون‌شکنی‌اند.
- **راه‌حل مشخص:** مقیاس ۴/۸ با متغیر: ۸، ۱۶، ۲۴. هر عددی بیرون از این مقیاس، از فرم بیرون می‌رود. کد کامل در نسخه بهبودیافته.

## فرم بهبودیافته

نتیجه اعمال هر سه نکته — فرم تمیز، RTL، موبایل‌اول، با همه حالت‌ها:

```html
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>ساخت حساب کاربری</title>
  <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
  <main class="auth-card">
    <h1>ساخت حساب کاربری</h1>

    <form action="/register" method="post" class="auth-form">

      <div class="field">
        <label for="name">نام</label>
        <input id="name" name="name" type="text" autocomplete="name" required>
      </div>

      <div class="field">
        <label for="email">ایمیل</label>
        <input id="email" name="email" type="email" dir="ltr"
               autocomplete="email" required>
      </div>

      <div class="field">
        <label for="password">رمز عبور</label>
        <input id="password" name="password" type="password" dir="ltr"
               autocomplete="new-password" minlength="8" required>
      </div>

      <button type="submit" class="btn btn-primary">ثبت‌نام</button>
    </form>
  </main>
</body>
</html>
```

```css
/* register.css — clean RTL form
   فرم تمیز راست‌به‌چپ */

:root {
  /* Spacing on a strict 4/8 scale
     فاصله‌ها فقط از مقیاس ۴/۸ */
  --space-1: 4px;
  --space-2: 8px;
  --space-3: 16px;
  --space-4: 24px;
  --space-5: 32px;
  --radius: 8px;

  /* One palette: primary, neutrals, two semantic colors
     یک پالت: اصلی، خنثی‌ها، دو رنگ معنایی */
  --text: #1e293b;
  --muted: #475569;
  --border: #cbd5e1;
  --focus: #1d4ed8;
  --btn-bg: #1d4ed8;
  --btn-bg-hover: #1e40af;
  --btn-text: #ffffff;
}

* {
  box-sizing: border-box;
}

body {
  margin: 0;
  font-family: Vazirmatn, Tahoma, sans-serif;
  color: var(--text);
  background: #f1f5f9;
  line-height: 1.7;
}

.auth-card {
  max-width: 24rem;
  margin: var(--space-5) auto;
  padding: var(--space-4);
  background: #ffffff;
  border: 1px solid var(--border);
  border-radius: var(--radius);
}

.auth-card h1 {
  /* One type scale: 1.25rem for page title
     یک مقیاس تایپ: عنوان صفحه 1.25rem */
  font-size: 1.25rem;
  margin: 0 0 var(--space-4);
}

.field {
  display: flex;
  flex-direction: column;
  gap: var(--space-1);
  margin-bottom: var(--space-3);
}

.field label {
  font-size: 0.875rem;
  color: var(--muted);
}

.field input {
  padding: var(--space-2) var(--space-3);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  font: inherit;
  width: 100%;
}

input:focus-visible {
  /* Keyboard focus is always visible — never removed
     فوکوس کیبورد همیشه دیده می‌شود — هرگز حذف نمی‌شود */
  outline: 2px solid var(--focus);
  outline-offset: 2px;
}

.btn {
  width: 100%;
  padding: var(--space-2) var(--space-3);
  border: none;
  border-radius: var(--radius);
  font: inherit;
  cursor: pointer;
}

.btn-primary {
  /* White on #1d4ed8 — passes WCAG AA
   * متن سفید روی #1d4ed8 از WCAG AA عبور می‌کند */
  background: var(--btn-bg);
  color: var(--btn-text);
}

.btn-primary:hover {
  background: var(--btn-bg-hover);
}

.btn-primary:disabled {
  /* Disabled is clearly disabled
     حالت غیرفعال، به‌وضوح غیرفعال است */
  opacity: 0.6;
  cursor: not-allowed;
}
```

سه تصمیم کلیدی این خروجی: پالت روی یک رنگ اصلی و خنثی‌ها بسته شد و رنگ تازه‌ای وارد نشد؛ فاصله‌های ۶ و ۱۰ و ۱۳ پیکسل به ۸ و ۱۶ و ۲۴ مهاجرت کردند؛ و فیلدهای لاتین (ایمیل و رمز) با `dir="ltr"` داخل خودِ فیلد چپ‌چین شدند تا تایپ آسان بماند، در حالی که برچسب‌ها راست‌چین ماندند.
