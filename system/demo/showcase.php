<?php

/**
 * دموی یکپارچه (Showcase)
 * ============================
 * یک «داستان واقعی» که همه‌ی سیستم‌های این کتابخانه را به هم وصل می‌کند.
 *
 * سناریو: شبکه‌ی اجتماعی + فروشگاه + ربات تلگرام
 * ------------------------------------------------
 *   ۱. کاربر جدید ثبت‌نام می‌کند → queue job → اعلان خوش‌آمد
 *   ۲. سارا (editor) پست می‌نویسد → publish → اعلان برای فالوورها
 *   ۳. امیر پست را لایک/کامنت/امتیاز می‌دهد → اعلان برای سارا + ActivityFeed
 *   ۴. امیر فالوور سارا می‌شود → Timeline پر می‌شود
 *   ۵. ورود با JWT → استفاده از API
 *   ۶. Rate limiter جلوی brute-force را می‌گیرد
 *   ۷. خرید: سبد → تخفیف → پرداخت با کیف پول → فاکتور → اعلان
 *   ۸. ربات تلگرام: /start و /latest را جواب می‌دهد
 *   ۹. داشبورد: آمار کلی همه‌ی سیستم‌ها
 *
 * برای دیدن همه‌ی این‌ها: php console demo
 */

declare(strict_types=1);

use App\Auth\AuditTrail;
use App\Auth\JwtManager;
use App\Auth\LoginHistory;
use App\Auth\RateLimiter;
use App\Auth\TotpService;
use App\Core\Application;
use App\Core\Events\GenericEvent;
use App\Core\Exceptions\RateLimitException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Middleware\CorsMiddleware;
use App\Core\Middleware\SecurityHeadersMiddleware;
use App\Database\Seeder;
use App\Social\ActivityFeed;

$app = Application::getInstance();

// چاپ عنوان بخش
function section(string $title): void
{
    echo "\n\033[1;36m" . str_repeat('=', 64) . "\033[0m\n";
    echo "\033[1;36m  {$title}\033[0m\n";
    echo "\033[1;36m" . str_repeat('=', 64) . "\033[0m\n";
}

function step(string $message): void
{
    echo "\033[0;37m▸ {$message}\033[0m\n";
}

function result(mixed $value): void
{
    if (is_array($value)) {
        echo "  \033[0;90m" . json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\033[0m\n";
        return;
    }
    echo "  \033[0;90m" . (string) $value . "\033[0m\n";
}

echo "\033[1;35m"
    . "╔══════════════════════════════════════════════════════════╗\n"
    . "║        PHP Backend System Library — Showcase Demo        ║\n"
    . "║   (Routing • Auth • Content • Social • Commerce • Queue)  ║\n"
    . "╚══════════════════════════════════════════════════════════╝\033[0m\n";

// ---------------------------------------------------------------
// آماده‌سازی: migrate + seed
// ---------------------------------------------------------------
section('۰) آماده‌سازی دیتابیس (Migrate + Seed)');

/** @var \App\Database\Migrator $migrator */
$migrator = $app->get(\App\Database\Migrator::class);
$ran = $migrator->migrate();
step('Migrationهای اجراشده:');
result($ran);

$seeder = new Seeder($app->get('db'));
$seeded = $seeder->run();
step('داده‌ی اولیه:');
result($seeded);

/** @var \App\Notification\NotificationManager $notifier */
$notifier = $app->get(\App\Notification\NotificationManager::class);
/** @var \App\Core\Events\EventDispatcher $events */
$events = $app->get('events');
/** @var \App\Utils\Logger\Logger $logger */
$logger = $app->get('logger');

// ---------------------------------------------------------------
// ۱) ثبت‌نام کاربر جدید (Auth + Validation + Event)
// ---------------------------------------------------------------
section('۱) ثبت‌نام و ورود (Auth: register / login / JWT)');

/** @var \App\Auth\AuthService $auth */
$auth = $app->get(\App\Auth\AuthService::class);

step('اعتبارسنجی ورودی نامعتبر → خطای 422 با پیام فارسی:');
try {
    \App\Utils\Validator::make(['email' => 'not-an-email'], ['email' => 'required|email']);
} catch (\App\Core\Exceptions\ValidationException $e) {
    result($e->extra());
}

step('ثبت‌نام «رضا» با ایمیل معتبر:');
$reza = $auth->register('رضا', 'reza@site.dev', 'reza12345');
result(['id' => $reza['id'], 'name' => $reza['name'], 'role' => $reza['role']]);

// رویداد ثبت‌نام → اعلان خوش‌آمدگویی (event-driven)
$events->dispatch(new GenericEvent('user.registered', ['user_id' => $reza['id'], 'name' => 'رضا']));

step('اعلان‌های خوانده‌نشده‌ی رضا (باید خوش‌آمد داشته باشد):');
result($notifier->unread($reza['id']));

step('ورود سارا → JWT توکن برای API:');
/** @var \App\Auth\UserRepository $users */
$users = $app->get(\App\Auth\UserRepository::class);
$sara = $users->findByEmail('sara@site.dev');
/** @var JwtManager $jwt */
$jwt = $app->get(JwtManager::class);
$token = $jwt->issue(['sub' => (int) $sara['id'], 'role' => 'editor'], ttlSeconds: 900);
result(['token' => substr($token, 0, 48) . '…', 'length' => strlen($token)]);

step('بازکردن توکن (parse):');
result($jwt->parse($token));

step('توکن دستکاری‌شده → رد می‌شود:');
$evil = substr($token, 0, -3) . 'abc';
result($jwt->isValid($evil) ? 'قبول شد (اشتباه!)' : 'رد شد ✔ (امضای نامعتبر)');

// ---------------------------------------------------------------
// ۲) Rate limiting — جلوی brute-force
// ---------------------------------------------------------------
section('۲) محدودسازی نرخ (Rate Limiter ضد brute-force)');

/** @var RateLimiter $limiter */
$limiter = $app->get(RateLimiter::class);
$limiter->clear('login:hacker@site.dev:cli');

step('۵ تلاش ناموفق پیاپی → ششمین تلاش قفل می‌شود:');
try {
    for ($i = 1; $i <= 6; $i++) {
        try {
            $auth->login('hacker@site.dev', 'wrong-password', 'cli');
        } catch (\App\Core\Exceptions\AuthenticationException) {
            echo "  تلاش {$i}: رد شد (ایمیل/رمز اشتباه)\n";
        }
    }
} catch (RateLimitException $e) {
    echo "  \033[1;33mتلاش ۶: {$e->getMessage()} ✔ (429 Too Many Requests)\033[0m\n";
}

// ---------------------------------------------------------------
// ۳) محتوا: پست، اسلاگ، تگ، کامنت، moderate، سئو
// ---------------------------------------------------------------
section('۳) سیستم محتوا (Post / Slug / Tag / Comment / Moderation)');

/** @var \App\Content\PostService $posts */
$posts = $app->get(\App\Content\PostService::class);
/** @var \App\Content\TagService $tags */
$tags = $app->get(\App\Content\TagService::class);
/** @var \App\Content\CommentService $comments */
$comments = $app->get(\App\Content\CommentService::class);
/** @var \App\Content\SeoService $seo */
$seo = $app->get(\App\Content\SeoService::class);
/** @var \App\Content\RevisionService $revisions */
$revisions = $app->get(\App\Content\RevisionService::class);

step('سارا پست جدیدی می‌نویسد (draft):');
$newPost = $posts->create((int) $sara['id'], [
    'title' => 'Queue در PHP: کارهای سنگین را به بعد بسپار!',
    'body' => 'صف کارها به کاربر سرعت می‌دهد و خطاها را با retry مهار می‌کند...',
]);
result(['id' => $newPost['id'], 'slug' => $newPost['slug'], 'status' => $newPost['status']]);

step('برچسب‌گذاری پست:');
$tags->syncPostTags((int) $newPost['id'], ['php', 'queue', 'performance']);
result($tags->tagsForPost((int) $newPost['id']));

step('ارسال پست به بررسی → انتشار (چرخه‌ی وضعیت):');
$posts->transition((int) $newPost['id'], \App\Content\PostService::STATUS_REVIEW);
$published = $posts->publish((int) $newPost['id']);
result(['status' => $published['status'], 'published_at' => $published['published_at']]);

step('امیر نظر می‌گذارد (pending → باید moderate شود):');
$amir = $users->findByEmail('amir@site.dev');
$comment = $comments->add((int) $newPost['id'], (int) $amir['id'], 'چه مقاله‌ی خوبی! صبر coordinator بدون Redis رو هم بگو 🙂');
result(['id' => $comment['id'], 'status' => $comment['status']]);

step('مدیر نظر را تأیید می‌کند → اعلان برای امیر:');
$approved = $comments->moderate((int) $comment['id'], \App\Content\CommentService::STATUS_APPROVED);
result(['status' => $approved['status'], 'notif_count_amir' => $notifier->unreadCount((int) $amir['id'])]);

step('متا تگ‌های SEO برای این پست:');
$meta = $seo->metaForPost($published);
result([
    'title' => $meta['title'],
    'description' => mb_substr($meta['description'], 0, 60) . '…',
    'robots' => $meta['robots'],
]);

// ---------------------------------------------------------------
// ۴) اجتماعی: لایک، امتیاز، فالو، تایم‌لاین، فید
// ---------------------------------------------------------------
section('۴) سیستم اجتماعی (Like / Rating / Follow / Timeline / Feed)');

/** @var \App\Social\LikeService $likes */
$likes = $app->get(\App\Social\LikeService::class);
/** @var \App\Social\RatingService $ratings */
$ratings = $app->get(\App\Social\RatingService::class);
/** @var \App\Users\FollowService $follows */
$follows = $app->get(\App\Users\FollowService::class);
/** @var \App\Social\Timeline $timeline */
$timeline = $app->get(\App\Social\Timeline::class);

step('امیر و رضا پست را لایک می‌کنند (→ اعلان برای سارا):');
$likes->toggle((int) $newPost['id'], (int) $amir['id']);
$likes->toggle((int) $newPost['id'], (int) $reza['id']);
result([
    'likes' => $likes->countForPost((int) $newPost['id']),
    'sara_unread_notifs' => $notifier->unreadCount((int) $sara['id']),
]);

step('امتیاز ۵ ستاره از امیر:');
$ratings->rate('post', (int) $newPost['id'], (int) $amir['id'], 5);
$ratings->rate('post', (int) $newPost['id'], (int) $reza['id'], 4);
result($ratings->summary('post', (int) $newPost['id']));

step('رضا دنبال‌کننده‌ی سارا می‌شود:');
$follows->follow((int) $reza['id'], (int) $sara['id']);
result(['sara_stats' => $follows->stats((int) $sara['id'])]);

step('تایم‌لاین خانه‌ی امیر (پست‌های فالوورها):');
foreach ($timeline->homeTimeline((int) $amir['id'], limit: 3) as $post) {
    echo "  • [{$post['author_name']}] {$post['title']}\n";
}

/** @var ActivityFeed $feed */
$feed = $app->get(ActivityFeed::class);
step('فید فعالیت امیر (جمله‌های انسانی):');
foreach (array_slice($feed->personalFeed((int) $amir['id'], 5), 0, 3) as $activity) {
    echo '  • ' . $feed->describe($activity) . "\n";
}

// ---------------------------------------------------------------
// ۵) صف و زمان‌بند (Queue + Retry)
// ---------------------------------------------------------------
section('۵) صف کارها (Queue + Worker + Retry)');

/** @var \App\Queue\DatabaseQueue $queue */
$queue = $app->get('queue');

step('سه کار به صف اضافه می‌شود (ارسال ایمیل‌ها بعد از publish):');
$queue->push(\App\Jobs\SendNewsletterJob::class, ['postId' => (int) $newPost['id']], 'emails');
$queue->push(\App\Jobs\SyncSearchIndexJob::class, ['postId' => (int) $newPost['id']]);
$queue->push(\App\Jobs\SendNewsletterJob::class, ['postId' => 999999]); // پست ناموجود → شکست/تلاش مجدد
result(['pending_jobs' => count($app->get('db')->select('SELECT id FROM jobs'))]);

step('Worker صف را اجرا می‌کند (success / retry / fail):');
/** @var \App\Queue\QueueWorker $worker */
$worker = $app->get(\App\Queue\QueueWorker::class);
$worker->runNext('emails'); // موفق
$worker->runNext('default'); // موفق
$worker->runNext('default'); // شکست → تلاش مجدد زمان‌بندی می‌شود
$stats = $app->get('db')->selectOne('SELECT COUNT(*) AS c FROM jobs')['c'];
result(['jobs_left' => (int) $stats, 'توضیح' => 'کار شکست‌خورده با backoff برای retry زمان‌بندی شد']);

// ---------------------------------------------------------------
// ۶) کش (Cache + Tag invalidation)
// ---------------------------------------------------------------
section('۶) کش (Cache + Tags + Lock)');

/** @var \App\Cache\CacheManager $cache */
$cache = $app->get(\App\Cache\CacheManager::class);

step('کوئری سنگین «آمار سایت» زیر کش می‌رود (remember):');
$heavyStats = $cache->remember('site.stats', 600, static fn(): array => [
    'users' => (int) $app->get('db')->selectOne('SELECT COUNT(*) AS c FROM users')['c'],
    'posts' => (int) $app->get('db')->selectOne('SELECT COUNT(*) AS c FROM posts')['c'],
    'likes' => (int) $app->get('db')->selectOne('SELECT COUNT(*) AS c FROM post_likes')['c'],
]);
result($heavyStats);

step('دوباره می‌خوانیم — بدون محاسبه‌ی مجدد (hit):');
result($cache->store()->get('site.stats'));

// ---------------------------------------------------------------
// ۷) فروشگاه (Cart / Coupon / Order / Wallet / Invoice)
// ---------------------------------------------------------------
section('۷) فروشگاه و پرداخت (Commerce + Wallet + Invoice)');

/** @var \App\Commerce\ProductService $products */
$products = $app->get(\App\Commerce\ProductService::class);
/** @var \App\Commerce\CartService $cart */
$cart = $app->get(\App\Commerce\CartService::class);
/** @var \App\Commerce\CouponService $coupons */
$coupons = $app->get(\App\Commerce\CouponService::class);
/** @var \App\Commerce\WalletService $wallet */
$wallet = $app->get(\App\Commerce\WalletService::class);
/** @var \App\Commerce\WalletPayment $walletPay */
$walletPay = $app->get(\App\Commerce\WalletPayment::class);

step('محصولات نمونه + کد تخفیف ساخته می‌شود:');
$course = $products->create(['title' => 'دوره‌ی جامع PHP Backend', 'description' => 'از صفر تا معماری', 'price' => 2_900_000, 'stock' => 10]);
$ebook = $products->create(['title' => 'کتاب الگوهای طراحی', 'description' => 'Design Patterns به زبان ساده', 'price' => 450_000, 'stock' => 50]);
$coupons->create('NOWRUZ20', 'percent', 20, maxDiscount: 500_000, minAmount: 500_000);
result(['course_id' => $course['id'], 'ebook_id' => $ebook['id'], 'coupon' => 'NOWRUZ20 (20% تا سقف ۵۰۰هزار)']);

step('امیر سبد می‌چیند (موجودی رزرو می‌شود):');
$cartId = 'cart-amir-' . $amir['id'];
$cart->add($cartId, (int) $course['id'], 1);
$cart->add($cartId, (int) $ebook['id'], 2);
result([
    'items' => count($cart->items($cartId)),
    'subtotal' => $cart->total($cartId),
    'course_reserved' => $app->get(\App\Commerce\InventoryService::class)->available((int) $course['id']) . '/10 آزاد',
]);

step('شارژ کیف پول امیر (شارژ هدیه ثبت‌نام):');
$wallet->deposit((int) $amir['id'], 5_000_000, 'gift', null, 'هدیه‌ی خوش‌آمدگویی');
result(['balance' => $wallet->balance((int) $amir['id'])]);

step('ساخت سفارش با کد تخفیف NOWRUZ20:');
/** @var \App\Commerce\OrderService $orders */
$orders = $app->get(\App\Commerce\OrderService::class);
$order = $orders->createFromCart($cartId, (int) $amir['id'], 'NOWRUZ20');
result([
    'order_id' => $order['id'],
    'subtotal' => $order['subtotal'],
    'discount' => $order['discount'],
    'total' => $order['total'],
    'status' => $order['status'],
]);

step('پرداخت با کیف پول → فاکتور صادر می‌شود (رویداد order.paid):');
$paidOrder = $walletPay->pay((int) $amir['id'], (int) $order['id']);
/** @var \App\Commerce\InvoiceService $invoices */
$invoice = $app->get(\App\Commerce\InvoiceService::class)->forOrder((int) $order['id']);
result([
    'status' => $paidOrder['status'],
    'invoice_number' => $invoice['number'] ?? null,
    'wallet_balance' => $wallet->balance((int) $amir['id']),
    'amir_notifications' => $notifier->unreadCount((int) $amir['id']),
]);

step('گردش کیف پول امیر (ledger):');
foreach ($wallet->statement((int) $amir['id']) as $transaction) {
    echo "  • {$transaction['type']} {$transaction['amount']} ریال — {$transaction['description']}\n";
}

// ---------------------------------------------------------------
// ۸) ربات تلگرام (Bot + CommandRouter)
// ---------------------------------------------------------------
section('۸) ربات تلگرام (Telegram Bot)');

/** @var \App\Telegram\TelegramClient $bot */
$bot = $app->get(\App\Telegram\TelegramClient::class);
$router = new \App\Telegram\CommandRouter();

$router->register('start', static function (\App\Telegram\TelegramUpdate $update) use ($bot): string {
    $bot->sendMessage($update->chatId, "سلام! به ربات <b>PHP System Library</b> خوش آمدی 👋\n/latest را امتحان کن.");
    return 'handled';
});

$router->register('latest', static function (\App\Telegram\TelegramUpdate $update, ?string $arg) use ($bot, $posts): string {
    $count = is_numeric($arg) ? max(1, (int) $arg) : 3;
    $latest = $posts->publishedPosts(limit: $count);

    $lines = ["آخرین پست‌ها:"];
    foreach ($latest as $post) {
        $lines[] = "• {$post['title']} — {$post['author_name']}";
    }

    $bot->sendMessage($update->chatId, implode("\n", $lines));
    return 'handled';
});

$router->fallback(static function (\App\Telegram\TelegramUpdate $update) use ($bot): string {
    $bot->sendMessage($update->chatId, 'دستور را نمی‌شناسم. /start را بزن.');
    return 'fallback';
});

step('پیام "/start" از تلگرام فیک می‌آید:');
$router->dispatch(\App\Telegram\TelegramUpdate::fromPayload([
    'update_id' => 1,
    'message' => ['chat' => ['id' => 555], 'from' => ['id' => 555], 'text' => '/start'],
]));

step('پیام "/latest 2" → دو پست آخر ارسال می‌شود:');
$router->dispatch(\App\Telegram\TelegramUpdate::fromPayload([
    'update_id' => 2,
    'message' => ['chat' => ['id' => 555], 'from' => ['id' => 555], 'text' => '/latest 2'],
]));

step('پیام ناشناخته → fallback:');
$router->dispatch(\App\Telegram\TelegramUpdate::fromPayload([
    'update_id' => 3,
    'message' => ['chat' => ['id' => 555], 'from' => ['id' => 555], 'text' => 'سلام ربات'],
]));

// ---------------------------------------------------------------
// ۹) HTTP لایه: Router + Middleware + Controller
// ---------------------------------------------------------------
section('۹) HTTP هسته (Router + Middleware + Exception)');

/** @var Router $httpRouter */
$httpRouter = $app->get(Router::class);

$httpRouter->group('/api', function (Router $r): void {
    $r->get('/posts', [\App\Http\Controllers\PostApiController::class, 'index']);
    $r->get('/posts/{id:\d+}', [\App\Http\Controllers\PostApiController::class, 'show'], 'posts.show');
    $r->post('/posts', [\App\Http\Controllers\PostApiController::class, 'store']);
}, [SecurityHeadersMiddleware::class, CorsMiddleware::class]);

$httpRouter->get('/health', static fn() => Response::json(['status' => 'ok', 'time' => date('H:i:s')]));

step('GET /api/posts (با میدل‌ویر امنیتی):');
$httpResponse = $app->handle(Request::create('/api/posts', 'GET'));
echo "  {$httpResponse->send()}\n";

step('GET /api/posts/1 → پست اول با author:');
$httpResponse = $app->handle(Request::create('/api/posts/1', 'GET'));
echo "  " . mb_substr((string) json_decode($httpResponse->getBody())->data->title, 0, 50) . "…\n";

step('POST /api/posts بدون لاگین → 401 AuthenticationException:');
$httpResponse = $app->handle(Request::create('/api/posts', 'POST', ['title' => 'x']));
echo "  HTTP {$httpResponse->getStatus()} — " . json_decode($httpResponse->getBody())->message . "\n";

step('GET /not-exist → 404 از Exception Handler:');
$httpResponse = $app->handle(Request::create('/not-exist'));
echo "  HTTP {$httpResponse->getStatus()} — " . json_decode($httpResponse->getBody())->message . "\n";

step('route() برای URL تولید می‌کند:');
result($httpRouter->route('posts.show', ['id' => 42]));

// ---------------------------------------------------------------
// ۱۰) امنیت اضافی: 2FA + Audit
// ---------------------------------------------------------------
section('۱۰) امنیت پیشرفته (2FA TOTP + Audit Trail)');

step('فعال‌سازی 2FA برای سارا (secret + otpauth URI):');
$secret = TotpService::generateSecret();
$app->get('db')->execute('UPDATE users SET totp_secret = ? WHERE id = ?', [$secret, (int) $sara['id']]);
result(['secret' => substr($secret, 0, 10) . '…', 'uri' => mb_substr(TotpService::provisioningUri($secret, (string) $sara['email']), 0, 60) . '…']);

step('کد ۶ رقمی الان → تأیید می‌شود:');
$code = TotpService::code($secret);
result(['code' => $code, 'verify' => TotpService::verify($secret, $code) ? 'تأیید ✔' : 'رد ✗']);

step('کد اشتباه → رد:');
result(['verify_wrong' => TotpService::verify($secret, '000000') ? 'تأیید (اشتباه!)' : 'رد شد ✔']);

/** @var AuditTrail $audit */
$audit = $app->get(AuditTrail::class);
step('Audit trail رویداد publish:');
foreach (array_slice($audit->forResource('post', (string) $newPost['id']), 0, 3) as $row) {
    echo "  • [{$row['created_at']}] {$row['action']} توسط #{$row['actor_id']}\n";
}

/** @var LoginHistory $loginHistory */
$loginHistory = $app->get(LoginHistory::class);
$loginHistory->record((int) $sara['id'], '5.120.10.20', 'Mozilla/5.0 (Windows) Chrome');
step('تاریخچه‌ی ورود سارا:');
result($loginHistory->forUser((int) $sara['id']));

// ---------------------------------------------------------------
// داشبورد نهایی
// ---------------------------------------------------------------
section('✅ داشبورد نهایی — همه‌ی سیستم‌ها با هم کار کردند');

$db = $app->get('db');
$summary = [
    'users' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM users')['c'],
    'posts' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM posts')['c'],
    'comments' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM comments')['c'],
    'likes' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM post_likes')['c'],
    'follows' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM follows')['c'],
    'notifications' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM notifications')['c'],
    'activities' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM activities')['c'],
    'orders' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM orders')['c'],
    'invoices' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM invoices')['c'],
    'jobs_pending' => (int) $db->selectOne('SELECT COUNT(*) AS c FROM jobs')['c'],
];
result($summary);

echo "\n\033[1;32m✔ دمو با موفقیت تمام شد؛ همه‌ی سیستم‌ها بدون خطای Fatal اجرا شدند.\033[0m\n";
echo "\033[0;90mکد هر بخش را در پوشه‌ی app/ بخوان؛ هر کلاس با کامنت آموزشی فارسی شروع می‌شود.\033[0m\n";
