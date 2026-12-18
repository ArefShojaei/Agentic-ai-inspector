<?php

/**
 * ارائه‌دهنده‌ی خدمات اصلی (Main Service Provider)
 * -----------------------------------------------------
 * نقطه‌ی اتصال همه‌ی ماژول‌ها به هم.
 *
 * «Dependency Graph» برنامه:
 *
 *   Env → Config → Logger → Database → همه‌ی سرویس‌ها
 *
 * این کلاس می‌گوید هر interface کدام پیاده‌سازی را بگیرد (DIP در عمل):
 *   ProfileRepositoryInterface → UserProfileRepository
 *   PaymentGateway              → FakePaymentGateway (در دمو)
 *   TransportInterface          → FakeTransport (در دمو؛ HttpTransport در production)
 *
 * سپس در boot() رویدادها به شنونده‌ها وصل می‌شوند:
 *   post.liked     → Notification
 *   order.paid     → Invoice + Notification
 *   ...
 */

declare(strict_types=1);

namespace App\Providers;

use App\Auth\AccessControl;
use App\Auth\AuthService;
use App\Auth\GuardInterface;
use App\Auth\JwtGuard;
use App\Auth\JwtManager;
use App\Auth\LoginHistory;
use App\Auth\AuditTrail;
use App\Auth\PasswordResetService;
use App\Auth\RateLimiter;
use App\Auth\SessionManager;
use App\Auth\UserRepository;
use App\Cache\CacheManager;
use App\Commerce\CartService;
use App\Commerce\CouponService;
use App\Commerce\InventoryService;
use App\Commerce\InvoiceService;
use App\Commerce\OrderService;
use App\Commerce\ProductService;
use App\Commerce\WalletPayment;
use App\Commerce\WalletService;
use App\Core\Application;
use App\Core\Config;
use App\Core\Contracts\ServiceProviderInterface;
use App\Core\Exceptions\Handler;
use App\Core\Events\EventDispatcher;
use App\Core\MiddlewarePipeline;
use App\Core\Router;
use App\Database\Connection;
use App\Database\Migrator;
use App\Database\Paginator;
use App\Database\Schema;
use App\Notification\DatabaseChannel;
use App\Notification\EmailChannel;
use App\Notification\NotificationManager;
use App\Notification\NotificationTemplate;
use App\Notification\PreferenceManager;
use App\Notification\SmsChannel;
use App\Queue\DatabaseQueue;
use App\Queue\QueueWorker;
use App\Queue\Scheduler;
use App\Telegram\FakeTransport;
use App\Telegram\TelegramClient;
use App\Telegram\TransportInterface;
use App\Users\ProfileRepositoryInterface;
use App\Users\ProfileService;
use App\Users\FollowService;
use App\Utils\Crypto;
use App\Utils\Logger\Logger;
use App\Utils\Logger\FileChannel;
use App\Utils\Logger\EchoChannel;

final class AppServiceProvider implements ServiceProviderInterface
{
    public function register(): void
    {
        $app = Application::getInstance();
        $config = $app->get(Config::class);

        // ---------------- زیرساخت ----------------

        // Logger: در CLI هم فایل هم echo؛ فایل در مسیر logs/
        $app->singleton(Logger::class, static function (\App\Core\Contracts\ContainerInterface $app): Logger {
            $base = $app->basePath();
            $debug = (bool) $app->get(Config::class)->get('app.debug', false);

            return new Logger(
                channels: [
                    new FileChannel($base . '/logs'),
                    new EchoChannel(withColor: PHP_SAPI === 'cli'),
                ],
                minimumLevel: $debug ? Logger::DEBUG : Logger::INFO,
            );
        });
        $app->singleton('logger', static fn(\App\Core\Contracts\ContainerInterface $app): Logger => $app->get(Logger::class));

        // Database (SQLite در دمو؛ در production: config database.default)
        $app->singleton(Connection::class, static function (\App\Core\Contracts\ContainerInterface $app): Connection {
            $dbConfig = $app->get(Config::class)->get('database', []);
            $connection = Connection::make($dbConfig);

            // SQLite در مسیر database/ اگر فایل است، پوشه را بساز
            $database = (string) ($dbConfig['database'] ?? ':memory:');
            if (str_starts_with($database, 'sqlite:')) {
                $database = substr($database, 7);
            }
            if ($database !== ':memory:' && !is_file($database)) {
                @dirname($database) && @mkdir(dirname($database), 0777, true);
            }

            return $connection;
        });
        $app->singleton('db', static fn(\App\Core\Contracts\ContainerInterface $app): Connection => $app->get(Connection::class));

        $app->singleton(Schema::class, static fn(\App\Core\Contracts\ContainerInterface $app): Schema => new Schema($app->get(Connection::class)));
        $app->singleton('db.schema', static fn(\App\Core\Contracts\ContainerInterface $app): Schema => $app->get(Schema::class));

        $app->singleton(Migrator::class, static fn(\App\Core\Contracts\ContainerInterface $app): Migrator => new Migrator(
            $app->get(Connection::class),
            $app->get(Schema::class),
            $app->basePath('database/migrations'),
        ));

        $app->singleton(Paginator::class, static fn(\App\Core\Contracts\ContainerInterface $app): Paginator => new Paginator($app->get(Connection::class)));

        // Exception Handler
        $app->singleton(Handler::class, static function (\App\Core\Contracts\ContainerInterface $app): Handler {
            $debug = (bool) $app->get(Config::class)->get('app.debug', false);
            return new Handler($app->get(Logger::class), $debug);
        });

        // ---------------- امنیت و احراز هویت ----------------

        $app->singleton(SessionManager::class);

        $app->singleton(Crypto::class, static function (\App\Core\Contracts\ContainerInterface $app): Crypto {
            $key = (string) $app->get(Config::class)->get('app.key', '');
            if ($key === '') {
                // کلید توسعه‌ی محلی (فقط دمو!) — production حتماً APP_KEY
                $key = 'base64:' . base64_encode(str_repeat('a', SODIUM_CRYPTO_AEAD_XCHACHA20POLY1305_IETF_KEYBYTES));
            }
            return new Crypto($key);
        });

        $app->singleton(JwtManager::class, static function (\App\Core\Contracts\ContainerInterface $app): JwtManager {
            $secret = (string) $app->get(Config::class)->get('app.jwt_secret', 'dev-secret-change-me');
            $ttl = (int) $app->get(Config::class)->get('app.jwt_ttl', 3600);
            return new JwtManager($secret, $ttl);
        });

        $app->singleton(UserRepository::class, static fn(\App\Core\Contracts\ContainerInterface $app): UserRepository => new UserRepository($app->get(Connection::class)));

        // Guard پیش‌فرض: سشن (web). برای API با JWT، JwtGuard با setToken
        $app->singleton(GuardInterface::class, static fn(\App\Core\Contracts\ContainerInterface $app): GuardInterface => new JwtGuard(
            $app->get(JwtManager::class),
            $app->get(UserRepository::class),
        ));

        $app->singleton(AuthService::class, static fn(\App\Core\Contracts\ContainerInterface $app): AuthService => new AuthService(
            $app->get(GuardInterface::class),
            $app->get(UserRepository::class),
            $app->get(RateLimiter::class),
            $app->get(Logger::class),
        ));

        $app->singleton(RateLimiter::class, static fn(\App\Core\Contracts\ContainerInterface $app): RateLimiter => new RateLimiter($app->get(Connection::class)));
        $app->singleton(PasswordResetService::class, static fn(\App\Core\Contracts\ContainerInterface $app): PasswordResetService => new PasswordResetService(
            $app->get(Connection::class),
            $app->get(UserRepository::class),
            $app->get(Crypto::class),
        ));
        $app->singleton(LoginHistory::class, static fn(\App\Core\Contracts\ContainerInterface $app): LoginHistory => new LoginHistory($app->get(Connection::class)));
        $app->singleton(AuditTrail::class, static fn(\App\Core\Contracts\ContainerInterface $app): AuditTrail => new AuditTrail($app->get(Connection::class)));

        // نقش‌ها و مجوزها — RBAC
        $app->singleton(AccessControl::class, static function (): AccessControl {
            $acl = new AccessControl();

            $acl->defineRole('member', ['comment.create', 'post.create', 'bookmark']);
            $acl->defineRole('editor', ['comment.create', 'post.create', 'post.update', 'post.publish', 'bookmark']);
            // admin همه‌چیز را می‌تواند (خود AccessControl مجوز می‌دهد)

            $acl->defineGate('post.update', static fn(?array $user, mixed $post): bool => $user !== null
                && ($user['role'] === 'admin' || (int) $user['id'] === (int) ($post['user_id'] ?? 0)));
            $acl->defineGate('post.delete', static fn(?array $user, mixed $post): bool => $user !== null
                && ($user['role'] === 'admin' || (int) $user['id'] === (int) ($post['user_id'] ?? 0)));

            return $acl;
        });

        // ---------------- کاربران و محتوا ----------------

        $app->singleton(ProfileRepositoryInterface::class, static fn(\App\Core\Contracts\ContainerInterface $app): ProfileRepositoryInterface
            => new \App\Users\UserProfileRepository($app->get(Connection::class)));
        $app->singleton(ProfileService::class, static fn(\App\Core\Contracts\ContainerInterface $app): ProfileService => new ProfileService(
            $app->get(ProfileRepositoryInterface::class),
            $app->get(Logger::class),
        ));
        $app->singleton(FollowService::class, static fn(\App\Core\Contracts\ContainerInterface $app): FollowService => new FollowService(
            $app->get(Connection::class),
            $app->get(EventDispatcher::class),
        ));

        $app->singleton(\App\Content\SlugGenerator::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Content\SlugGenerator
            => new \App\Content\SlugGenerator($app->get(Connection::class)));
        $app->singleton(\App\Content\PostService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Content\PostService
            => new \App\Content\PostService(
                $app->get(Connection::class),
                $app->get(\App\Content\SlugGenerator::class),
                $app->get(EventDispatcher::class),
            ));
        $app->singleton(\App\Content\SeoService::class);
        $app->singleton(\App\Content\CategoryService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Content\CategoryService
            => new \App\Content\CategoryService($app->get(Connection::class)));
        $app->singleton(\App\Content\TagService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Content\TagService
            => new \App\Content\TagService($app->get(Connection::class)));
        $app->singleton(\App\Content\CommentService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Content\CommentService
            => new \App\Content\CommentService($app->get(Connection::class), $app->get(EventDispatcher::class)));
        $app->singleton(\App\Content\RevisionService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Content\RevisionService
            => new \App\Content\RevisionService($app->get(Connection::class)));

        $app->singleton(\App\Social\LikeService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Social\LikeService
            => new \App\Social\LikeService($app->get(Connection::class), $app->get(EventDispatcher::class)));
        $app->singleton(\App\Social\BookmarkService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Social\BookmarkService
            => new \App\Social\BookmarkService($app->get(Connection::class)));
        $app->singleton(\App\Social\RatingService::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Social\RatingService
            => new \App\Social\RatingService($app->get(Connection::class)));
        $app->singleton(\App\Social\ActivityFeed::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Social\ActivityFeed
            => new \App\Social\ActivityFeed($app->get(Connection::class), $app->get(EventDispatcher::class)));
        $app->singleton(\App\Social\Timeline::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Social\Timeline
            => new \App\Social\Timeline($app->get(Connection::class)));

        // ---------------- اعلان ----------------

        $app->singleton(NotificationTemplate::class, static function (): NotificationTemplate {
            $templates = new NotificationTemplate();

            $templates->register('post.liked', static fn(array $data): array => [
                'title' => 'پست شما لایک شد ❤️',
                'message' => sprintf('کاربر #%d پست «#%d» شما را لایک کرد.', (int) ($data['user_id'] ?? 0), (int) ($data['post_id'] ?? 0)),
            ]);

            $templates->register('comment.approved', static fn(array $data): array => [
                'title' => 'نظرتان تأیید شد',
                'message' => sprintf('نظر شما برای پست #%d منتشر شد.', (int) ($data['post_id'] ?? 0)),
            ]);

            $templates->register('user.followed', static fn(array $data): array => [
                'title' => 'دنبال‌کننده‌ی جدید',
                'message' => sprintf('کاربر #%d شما را دنبال کرد.', (int) ($data['follower_id'] ?? 0)),
            ]);

            $templates->register('post.published', static fn(array $data): array => [
                'title' => 'پست شما منتشر شد ✅',
                'message' => sprintf('پست #%d منتشر شد و برای دنبال‌کننده‌ها قابل نمایش است.', (int) ($data['post_id'] ?? 0)),
            ]);

            $templates->register('order.paid', static fn(array $data): array => [
                'title' => 'پرداخت موفق',
                'message' => sprintf('سفارش #%d با موفقیت پرداخت شد.', (int) ($data['order_id'] ?? 0)),
            ]);

            $templates->register('user.registered', static fn(array $data): array => [
                'title' => 'خوش آمدی! 🎉',
                'message' => sprintf('حساب شما ساخته شد %s. سفر را شروع کن!', (string) ($data['name'] ?? '')),
            ]);

            return $templates;
        });

        $app->singleton(PreferenceManager::class, static fn(\App\Core\Contracts\ContainerInterface $app): PreferenceManager
            => new PreferenceManager($app->get(Connection::class)));

        $app->singleton(NotificationManager::class, static function (\App\Core\Contracts\ContainerInterface $app): NotificationManager {
            return new NotificationManager(
                channels: [
                    new DatabaseChannel($app->get(Connection::class)),
                    new EmailChannel($app->get(Logger::class)),
                    new SmsChannel($app->get(Logger::class)),
                ],
                templates: $app->get(NotificationTemplate::class),
                preferences: $app->get(PreferenceManager::class),
                connection: $app->get(Connection::class),
            );
        });
        $app->alias('notifier', NotificationManager::class);

        // ---------------- کش و صف ----------------

        $app->singleton(CacheManager::class, static function (\App\Core\Contracts\ContainerInterface $app): CacheManager {
            $config = $app->get(Config::class);
            return new CacheManager(
                driver: (string) $config->get('cache.driver', 'array'),
                cachePath: $app->basePath('storage/cache'),
            );
        });

        $app->singleton(DatabaseQueue::class, static fn(\App\Core\Contracts\ContainerInterface $app): DatabaseQueue => new DatabaseQueue($app->get(Connection::class)));
        $app->singleton('queue', static fn(\App\Core\Contracts\ContainerInterface $app): DatabaseQueue => $app->get(DatabaseQueue::class));

        $app->singleton(QueueWorker::class, static fn(\App\Core\Contracts\ContainerInterface $app): QueueWorker => new QueueWorker(
            $app->get(DatabaseQueue::class),
            $app,
            $app->get(Logger::class),
        ));

        $app->singleton(Scheduler::class, static fn(\App\Core\Contracts\ContainerInterface $app): Scheduler => new Scheduler($app->get(Logger::class)));

        // ---------------- فروشگاه ----------------

        $app->singleton(InventoryService::class, static fn(\App\Core\Contracts\ContainerInterface $app): InventoryService => new InventoryService($app->get(Connection::class)));
        $app->singleton(ProductService::class, static fn(\App\Core\Contracts\ContainerInterface $app): ProductService => new ProductService($app->get(Connection::class)));
        $app->singleton(CartService::class, static fn(\App\Core\Contracts\ContainerInterface $app): CartService => new CartService($app->get(Connection::class), $app->get(InventoryService::class)));
        $app->singleton(CouponService::class, static fn(\App\Core\Contracts\ContainerInterface $app): CouponService => new CouponService($app->get(Connection::class)));
        $app->singleton(OrderService::class, static fn(\App\Core\Contracts\ContainerInterface $app): OrderService => new OrderService(
            $app->get(Connection::class),
            $app->get(CartService::class),
            $app->get(InventoryService::class),
            $app->get(CouponService::class),
            $app->get(EventDispatcher::class),
        ));
        $app->singleton(WalletService::class, static fn(\App\Core\Contracts\ContainerInterface $app): WalletService => new WalletService($app->get(Connection::class), $app->get(EventDispatcher::class)));
        $app->singleton(WalletPayment::class, static fn(\App\Core\Contracts\ContainerInterface $app): WalletPayment => new WalletPayment(
            $app->get(WalletService::class),
            $app->get(OrderService::class),
        ));
        $app->singleton(InvoiceService::class, static fn(\App\Core\Contracts\ContainerInterface $app): InvoiceService => new InvoiceService($app->get(Connection::class)));
        $app->singleton(\App\Commerce\PaymentGateway::class, static fn(\App\Core\Contracts\ContainerInterface $app): \App\Commerce\PaymentGateway
            => new \App\Commerce\FakePaymentGateway($app->get(Connection::class)));

        // ---------------- تلگرام ----------------

        $app->singleton(TransportInterface::class, static fn(\App\Core\Contracts\ContainerInterface $app): TransportInterface
            => new FakeTransport($app->get(Logger::class)));

        $app->singleton(TelegramClient::class, static function (\App\Core\Contracts\ContainerInterface $app): TelegramClient {
            $token = (string) $app->get(Config::class)->get('services.telegram.bot_token', '123456:demo-token');
            return new TelegramClient($token, $app->get(TransportInterface::class));
        });
    }

    /**
     * بعد از ثبت همه‌ی سرویس‌ها: اتصال رویدادها به شنونده‌ها.
     * این‌جا «منطق برنامه» شکل می‌گیرد: لایک → اعلان؛ پرداخت → فاکتور.
     */
    public function boot(): void
    {
        $app = Application::getInstance();
        $events = $app->get(EventDispatcher::class);

        /** @var NotificationManager $notifier */
        $notifier = $app->get(NotificationManager::class);
        /** @var AuditTrail $audit */
        $audit = $app->get(AuditTrail::class);

        // پست لایک شد → اعلان برای نویسنده‌ی پست
        $events->listen('post.liked', static function ($event) use ($notifier): void {
            $data = $event->payload();
            $authorId = (int) ($data['post_author_id'] ?? 0);
            if ($authorId > 0 && $authorId !== (int) $data['user_id']) {
                $notifier->notify($authorId, 'post.liked', $data);
            }
        });

        // نظر تأیید شد → اعلان برای نویسنده‌ی نظر
        $events->listen('comment.approved', static function ($event) use ($notifier): void {
            $data = $event->payload();
            $notifier->notify((int) ($data['user_id'] ?? 0), 'comment.approved', $data);
        });

        // کسی فالو کرد → اعلان
        $events->listen('user.followed', static function ($event) use ($notifier): void {
            $data = $event->payload();
            $notifier->notify((int) ($data['following_id'] ?? 0), 'user.followed', $data);
        });

        // پست منتشر شد → اعلان برای نویسنده + audit
        $events->listen('post.published', static function ($event) use ($notifier, $audit): void {
            $data = $event->payload();
            $notifier->notify((int) ($data['author_id'] ?? 0), 'post.published', $data);
            $audit->log(null, 'post.published', 'post', (string) $data['post_id'], null, null);
        });

        // سفارش پرداخت شد → اعلان + صدور فاکتور (event-driven chain)
        $events->listen('order.status_changed', static function ($event) use ($app, $notifier): void {
            $data = $event->payload();

            if ($data['to'] === 'paid') {
                $notifier->notify((int) $data['user_id'], 'order.paid', $data);

                // صدور خودکار فاکتور
                $orders = $app->get(OrderService::class);
                $invoice = $app->get(InvoiceService::class);
                $invoice->issueForOrder($orders->findOrFail((int) $data['order_id']));
            }
        });

        // ثبت‌نام → ایمیل/اعلان خوش‌آمد
        $events->listen('user.registered', static function ($event) use ($notifier): void {
            $data = $event->payload();
            $notifier->notify((int) ($data['user_id'] ?? 0), 'user.registered', $data);
        });
    }
}
