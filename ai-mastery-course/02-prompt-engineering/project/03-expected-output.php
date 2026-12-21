<?php
/*
 * Expected output of prompt v3: a complete, secure survey form.
 * خروجی مورد انتظار از پرامپت نسخه ۳: یک فرم نظرسنجی کامل و امن.
 * در این درس یاد می‌گیرید: خروجی پرامپت حرفه‌ای چه شکلی است و
 * اعتبارسنجی، CSRF و خروجی امن چطور کنار هم می‌ایستند.
 * Run with: php -S localhost:8000 survey.php
 */

session_start();
// Connect to SQLite; the database file is created on first run.
// اتصال به SQLite؛ فایل دیتابیس در اولین اجرا ساخته می‌شود.
$pdo = new PDO('sqlite:' . __DIR__ . '/survey.db');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Create the responses table if it does not exist yet.
// ساخت جدول پاسخ‌ها در صورتی که هنوز وجود نداشته باشد.
$pdo->exec(
    'CREATE TABLE IF NOT EXISTS survey_responses (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        rating INTEGER NOT NULL,
        comment TEXT,
        created_at TEXT NOT NULL DEFAULT (datetime("now"))
    )'
);

// Generate the CSRF token once per session.
// تولید توکن CSRF، یک‌بار برای هر نشست.
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors  = [];
$success = false;

// Handle the submission: verify token, validate input, then insert.
// پردازش ارسال فرم: بررسی توکن، اعتبارسنجی ورودی و سپس درج.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        // Reject requests with a missing or invalid token.
        // رد درخواست‌هایی که توکن ندارند یا توکنشان نامعتبر است.
        $errors[] = 'نشست شما منقضی شده است؛ لطفاً فرم را دوباره ارسال کنید.';
    }

    // The rating is required: an integer between 1 and 5.
    // امتیاز اجباری است: عددی بین ۱ تا ۵.
    $rating = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT);
    if ($rating === false || $rating === null || $rating < 1 || $rating > 5) {
        $errors[] = 'لطفاً یک امتیاز بین ۱ تا ۵ انتخاب کنید.';
    }

    // The comment is optional: trim it, max 500 characters, server-side.
    // نظر اختیاری است: حذف فاصله‌های اضافه، حداکثر ۵۰۰ کاراکتر، سمت سرور.
    $comment = trim((string) ($_POST['comment'] ?? ''));
    if (mb_strlen($comment) > 500) {
        $errors[] = 'متن نظر حداکثر می‌تواند ۵۰۰ کاراکتر باشد.';
    }

    if ($errors === []) {
        // Insert the vote with a prepared statement.
        // درج رأی با prepared statement.
        $stmt = $pdo->prepare(
            'INSERT INTO survey_responses (rating, comment) VALUES (?, ?)'
        );
        $stmt->execute([$rating, $comment === '' ? null : $comment]);
        $success = true;
    }
}

// Aggregate results: the vote count for each star.
// نتایج تجمیعی: تعداد رأی برای هر ستاره.
$stats = $pdo->query(
    'SELECT rating, COUNT(*) AS votes FROM survey_responses GROUP BY rating'
)->fetchAll();

// The average rating, rounded to two decimals.
// میانگین امتیاز با دو رقم اعشار.
$average = $pdo->query(
    'SELECT ROUND(AVG(rating), 2) AS average FROM survey_responses'
)->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>نظرسنجی خرید شما</title>
    <style>
        /* Minimal RTL styling for the survey page. */
        /* استایل ساده راست‌به‌چپ برای صفحه نظرسنجی. */
        body { font-family: Tahoma, sans-serif; max-width: 480px; margin: 40px auto; }
        .error { color: #c0392b; }
    </style>
</head>
<body>
    <h1>از خرید خود چه می‌گویید؟</h1>

    <?php if ($success): ?>
        <p>نظر شما ثبت شد؛ سپاس از همراهی شما!</p>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
        <p class="error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endforeach; ?>
    <!-- Survey form: radio buttons for rating plus an optional comment. -->
    <!-- فرم نظرسنجی: دکمه‌های رادیویی برای امتیاز و یک نظر اختیاری. -->
    <form method="post" action="survey.php">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
        <?php for ($star = 1; $star <= 5; $star++): ?>
            <label><input type="radio" name="rating" value="<?= $star ?>" required> <?= $star ?></label>
        <?php endfor; ?>
        <br>
        <textarea name="comment" rows="4" cols="40" maxlength="500" placeholder="نظر شما (اختیاری)"></textarea>
        <br>
        <button type="submit">ثبت نظر</button>
    </form>

    <h2>نتایج تا این لحظه</h2>
    <?php if ($average !== null): ?>
        <p>میانگین امتیاز: <?= htmlspecialchars((string) $average, ENT_QUOTES, 'UTF-8') ?></p>
        <ul>
            <?php foreach ($stats as $row): ?>
                <li>امتیاز <?= (int) $row['rating'] ?>:
                    <?= (int) $row['votes'] ?> رأی</li>
            <?php endforeach; ?>
        </ul>
    <?php else: ?>
        <p>هنوز رأیی ثبت نشده است.</p>
    <?php endif; ?>
</body>
</html>
<?php
/*
 * تمرین:
 * ۱) فایل را اجرا کنید و دو رأی ثبت کنید؛ سپس قبل از خواندن فایل بازبینی،
 *    سه ایراد امنیتی یا تجربه کاربری در همین فایل پیدا کنید.
 * ۲) فرم را بدون انتخاب امتیاز ارسال کنید و ببینید کدام پیام می‌آید.
 *
 * جمع‌بندی:
 * ۱) هر قید پرامپت نسخه ۳ در این کد قابل ردیابی است.
 * ۲) امنیت با سه ابزار محقق شد: prepared statement، htmlspecialchars و توکن CSRF.
 * ۳) خروجی خوب نقطه پایان نیست؛ نقطه شروع بازبینی است.
 */
