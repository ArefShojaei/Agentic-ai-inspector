[← بازگشت به فصل ۱۰](../README.md) | [اسکیل: code-reviewer](SKILL.md)

نمونه خروجی اسکیل code-reviewer — این خروجی از فرمت خروجی اسکیل (جدول یافته‌ها با چهار ستون و حکم نهایی) پیروی کرده است.

## کد بازبینی‌شده

کاربر این فایل را برای ریفیوی قبل از merge داده:

```php
<?php
// public/register.php — user registration
// ثبت‌نام کاربر جدید

$db = new PDO('mysql:host=localhost;dbname=shop;charset=utf8mb4', 'root', '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name     = $_POST['name'];
    $email    = $_POST['email'];
    $password = $_POST['password'];

    if ($name && $email && $password) {
        $sql = "INSERT INTO users (name, email, password)
                VALUES ('$name', '$email', '$password')";
        $db->query($sql);

        echo "کاربر " . $name . " ثبت شد";
        header('Location: /welcome.php?name=' . $name);
        exit;
    }
}
```

## یافته‌ها

| فایل/خط | شدت | مشکل | پیشنهاد دقیق |
| --- | --- | --- | --- |
| `register.php:13-15` | critical | SQL با چسباندن مستقیم ورودی کاربر ساخته می‌شود؛ هر کاربری می‌تواند با یک `name` حاوی کوئری، دستور دلخواه روی دیتابیس اجرا کند (SQL Injection). | کوئری با `prepare` و پارامتر مقیدشده: `$stmt = $db->prepare('INSERT INTO users (name, email, password) VALUES (:name, :email, :password)'); $stmt->execute(['name' => $name, 'email' => $email, 'password' => $password]);` |
| `register.php:13-15` | critical | پسورد خام در دیتابیس ذخیره می‌شود؛ یک لو رفتن دیتابیس یعنی لو رفتن همه پسوردها. | هنگام درج: `password_hash($password, PASSWORD_DEFAULT)` و هنگام ورود: `password_verify($password, $row['password'])`. |
| `register.php:17-18` | critical | `echo` مستقیم `$name` — هر کاربری می‌تواند کد HTML/JS خودش را در صفحه اجرا کند (XSS)؛ و این خروجی قبل از `header()` یعنی ریدایرکت هم با Warning خراب می‌شود. | `echo` را کامل حذف کن (پیام موفقیت را در صفحه مقصد نشان بده) و هر جا متن کاربر چاپ شد: `htmlspecialchars($name, ENT_QUOTES, 'UTF-8')` — برای پارامتر URL هم `urlencode($name)`. |
| `register.php:8-12` | warning | اعتبارسنجی فقط «خالی نبودن» است: ایمیل نامعتبر، نام ۲ هزار کاراکتری و فضای خالی (`" "`) هم قبول می‌شوند؛ کلیدهای ارسال‌نشده هم notice می‌سازند. | `trim` روی هر سه؛ بعد `filter_var($email, FILTER_VALIDATE_EMAIL)` برای ایمیل و سقف طول (مثلاً `mb_strlen($name) <= 100`) برای نام؛ خطای مشخص فارسی برای هر مورد. |

فهرست کامل نیست؛ این چهار نکته مهم اول است.

## حکم نهایی

این فایل با سه یافته critical، در وضعیت فعلی قابل merge نیست — هیچ‌کدام از سه مورد اول نباید «بعداً» بماند. اولین اقدام: کوئری را به prepared statement و پسورد را به `password_hash` تبدیل کن؛ این دو تا در یک رِویز کوچک حذف می‌شوند و بعد XSS و اعتبارسنجی.

نکته مثبت که باید گفته شود: جدا کردن شاخه POST با `REQUEST_METHOD` و انتخاب PDO به‌جای `mysqli`، شروع درستی است — ساختار کلی فایل سالم است و همین چهار یافته، همه در همان فایل قابل اصلاح‌اند، بدون بازنویشی بزرگ.

گام بعدی پیشنهادی بعد از اصلاح: همین فایل را برای دور دوم بده تا تیک جدول بخورد؛ بعد این دو مورد را که در این دور جا نگرفتند چک کن: نبود توکن CSRF در فرم ارسال‌کننده، و انتقال اعتبارسنجی به یک کلاس جدا.
