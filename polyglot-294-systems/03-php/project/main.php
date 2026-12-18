<?php

/**
 * Autoloading System (#252) — PSR-4 بدون Composer
 * Mini\Core\Application → src/Core/Application.php
 * (همان کاری که Composer انجام می‌دهد، در ۱۰ خط — برای فهمیدن مکانیزم)
 */
spl_autoload_register(function (string $class): void {
    $prefix = 'Mini\\';
    if (!str_starts_with($class, $prefix)) return;
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/src/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) { require $file; return; }
    // classmap: کلاس‌هایی که چندتا در یک فایل‌اند (مثل Cms/Services.php):
    $map = [
        'Mini\\Cms\\ArticleService'  => 'Cms/Services.php',
        'Mini\\Cms\\CategoryService' => 'Cms/Services.php',
        'Mini\\Cms\\CommentService'  => 'Cms/Services.php',
        'Mini\\Cms\\LikeService'     => 'Cms/Services.php',
        'Mini\\Core\\AppError'        => 'Core/Errors.php',
        'Mini\\Core\\ValidationError' => 'Core/Errors.php',
        'Mini\\Core\\NotFoundError'   => 'Core/Errors.php',
        'Mini\\Core\\AuthError'       => 'Core/Errors.php',
        'Mini\\Core\\ForbiddenError'  => 'Core/Errors.php',
        'Mini\\Core\\RouteNotFoundError' => 'Core/Errors.php',
        'Mini\\Core\\ConflictError'   => 'Core/Errors.php',
        'Mini\\Repository\\InMemoryRepository' => 'Repository/Repository.php',
        'Mini\\Repository\\Repository' => 'Repository/Repository.php',
        'Mini\\Auth\\ArticlePolicy'  => 'Auth/AuthService.php',
        'Mini\\Http\\Request'  => 'Http/Message.php',
        'Mini\\Http\\Response' => 'Http/Message.php',
    ];
    if (isset($map[$class]) && is_file(__DIR__ . '/src/' . $map[$class])) {
        require __DIR__ . '/src/' . $map[$class];
    }
});

require __DIR__ . '/src/Http/providers.php';   // فایل توابع (function files autoload نمی‌شوند!)

use Mini\Core\Application;
use function Mini\Http\bootApplication;

$app = new Application(__DIR__);
$app = bootApplication($app);   // Service Provider (#18) — نصب سرویس‌ها + مسیرها

// ---------------- Event listeners (Observer #13 + Notification #76) ----------------
$app->events->listenWildcard('article.*', function (array $p) use ($app): void {
    $app->log('info', "🔔 رویداد مقاله #{$p['articleId']}");
});
$app->events->listen('comment.created', function (array $p) use ($app): void {
    $app->log('info', "🔔 دیدگاه #{$p['commentId']} در انتظار تأیید");
});
$app->events->listen('like.toggled', function (array $p) use ($app): void {
    $app->log('info', $p['liked'] ? "❤️ لایک جدید مقاله #{$p['articleId']}" : "💔 لایک مقاله #{$p['articleId']} حذف شد");
});

// ---------------- Seeder (#130) ----------------
$app->auth->register('مدیر سیستم', 'admin@mini.dev', 'admin1234', 'admin');
$app->auth->register('سارا نویسنده', 'sara@mini.dev', 'sara12345', 'editor');

// ---------------- دموی End-to-End ----------------
$out = [];
$show = function (string $title, array $res) use (&$out): void {
    $out[] = '';
    $out[] = "■■ {$title}";
    $out[] = "   → {$res['status']}";
    if (!empty($res['body'])) $out[] = '   ← ' . mb_substr($res['body'], 0, 200);
};
$send = fn (string $m, string $u, array $h = [], array $b = []) => $app->send($m, $u, $h, $b);

$show('GET /health', $send('GET', '/health'));

$show('POST /register', $send('POST', '/register', [], [
    'name' => 'کاربر تازه', 'email' => 'new@user.dev',
    'password' => 'pass1234', 'password_confirm' => 'pass1234',
]));

$login = $send('POST', '/login', [], ['email' => 'sara@mini.dev', 'password' => 'sara12345']);
$show('POST /login (editor)', $login);
$sara = json_decode($login['body'], true);
$saraH = ['x-auth-token' => $sara['token']];

$show('POST /categories', $send('POST', '/categories', $saraH, ['name' => 'برنامه‌نویسی']));

$art = $send('POST', '/articles', $saraH, [
    'title' => 'آموزش PHP از صفر',
    'content' => 'PHP زبان وب است و فریم‌ورک‌ها با آن ساخته می‌شوند...',
    'categoryId' => 1,
]);
$show('POST /articles (editor → draft)', $art);

$show('GET /articles/1 (draft → 404)', $send('GET', '/articles/1'));
$show('POST /articles/1/publish', $send('POST', '/articles/1/publish', $saraH));
$show('GET /articles/1 (published)', $send('GET', '/articles/1'));
$show('POST /articles/1/like', $send('POST', '/articles/1/like', $saraH));
$show('POST /articles/1/comments', $send('POST', '/articles/1/comments', $saraH, [
    'content' => 'مقاله فوق‌العاده‌ای بود، ممنون!',
]));
$show('GET /articles/1/comments (تأییدنشده → خالی)', $send('GET', '/articles/1/comments'));

$adminLogin = $send('POST', '/login', [], ['email' => 'admin@mini.dev', 'password' => 'admin1234']);
$adminH = ['x-auth-token' => json_decode($adminLogin['body'], true)['token']];

$pending = $send('GET', '/admin/comments/pending', $adminH);
$show('GET /admin/comments/pending', $pending);
$commentId = json_decode($pending['body'], true)['data'][0]['id'];

$show("PATCH /comments/{$commentId}/moderate", $send('PATCH', "/comments/{$commentId}/moderate", $adminH, [
    'decision' => 'approved',
]));
$show('GET /articles/1/comments (بعد تأیید)', $send('GET', '/articles/1/comments'));

$show('GET /not-exists (404)', $send('GET', '/not-exists'));
$show('POST /articles بدون ورود (401)', $send('POST', '/articles', [], []));
$show('POST /register با داده غلط (422)', $send('POST', '/register', [], [
    'name' => 'ع', 'email' => 'بد', 'password' => '1',
]));
$show('PUT /articles/1 توسط reader (403)', (function () use ($app, $send): array {
    $reg = $send('POST', '/register', [], [
        'name' => 'رضا فقط‌خواننده', 'email' => 'reader@mini.dev',
        'password' => 'reader123', 'password_confirm' => 'reader123',
    ]);
    $rLogin = $send('POST', '/login', [], ['email' => 'reader@mini.dev', 'password' => 'reader123']);
    $rTok = ['x-auth-token' => json_decode($rLogin['body'], true)['token']];
    return $send('PUT', '/articles/1', $rTok, ['title' => 'هک؟!']);
})());

$show('GET /admin/dashboard (admin)', $send('GET', '/admin/dashboard', $adminH));
$show('GET /admin/dashboard بدون ورود (401)', $send('GET', '/admin/dashboard'));

// ---------------- پایان صف ----------------
$app->container->resolve(\Mini\Queue\Queue::class)->flush();

// ---------------- گزارش ----------------
$out[] = '';
$out[] = '═══ لاگ اپلیکیشن (#225 Logger) ═══';
foreach ($app->logs() as $l) $out[] = "  [{$l['level']}] {$l['message']}";

$out[] = '';
$out[] = '═══ تاریخچه‌ی رویدادها (Audit #238) ═══';
foreach ($app->events->history() as [$name, $at]) $out[] = "  • {$name} @{$at}";

$out[] = '';
$out[] = '═══ سیستم‌های فایل زمینه فعال در MiniFW-PHP ═══';
$out[] = '  Core: Routing#1 Request#3 Response#4 Middleware#5 Controller#6 Container#7 DI#8';
$out[] = '        Config#9 Env#10 Events#11 Dispatcher#12 Observer#13 Lifecycle#14 Exception#15 Provider#18 Autoloading#252';
$out[] = '  Data: Repository#128 Validation#134 Pagination#138 Filtering#141 Sorting#142 SoftDelete#147';
$out[] = '  Security: Auth#21 Login#23 Register#24 Logout#25 Token#28 Role#35 Permission#36 Policy#37 Gate#38';
$out[] = '            RateLimiter#39 CSRF#40 CORS#43 SecurityHeaders#44';
$out[] = '  CMS: Admin#54 Dashboard#55 Article#57 Category#58 Comment#60 Like#61 Moderation#66';
$out[] = '       Draft#69 Publish#70 Slug#72';
$out[] = '  Async: Queue#169 Job#170 Retry#174 FailedJobs#175 Priority#176';

$report = implode(PHP_EOL, $out) . PHP_EOL;
echo $report;
file_put_contents(__DIR__ . '/demo-output.txt', $report);
echo PHP_EOL . '✅ گزارش در project/demo-output.txt ذخیره شد.' . PHP_EOL;
