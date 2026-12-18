<?php

declare(strict_types=1);

namespace Mini\Http;

// فایل‌های توابع autoload نمی‌شوند — دستی require می‌کنیم:
require_once __DIR__ . '/../Middleware/Builtin.php';

use Mini\Auth\AuthService;
use Mini\Cms\{ArticleService, CategoryService, CommentService, LikeService};
use Mini\Core\Application;
use Mini\Events\Dispatcher;
use function Mini\Middleware\{auth, cors, logging, rateLimiter, roleGuard, securityHeaders};
use Mini\Queue\Queue;
use Mini\Repository\InMemoryRepository;

/**
 * Service Provider (#18) — نصب middlewareها، ثبت سرویس‌ها و مسیرها
 * (معادل app/Providers/AppServiceProvider.php + routes/api.php در Laravel)
 */
function bootApplication(Application $app): Application
{
    $app->bootstrap();

    // ---------------- ثبت سرویس‌ها در Container (#7) ----------------
    $c = $app->container;
    $c->singleton(Controllers::class, Controllers::class);

    // سرویس‌های CMS با constructor تزریق خودکار (auto-wiring DI #8):
    $c->singleton(ArticleService::class, ArticleService::class);      // repo + events خودکار
    $c->singleton(CategoryService::class, CategoryService::class);
    $c->singleton(CommentService::class, CommentService::class);
    $c->singleton(LikeService::class, LikeService::class);

    // Repository bindingها — قرارداد → پیاده‌سازی (سبک فایل زمینه):
    $c->singleton(\Mini\Repository\Repository::class, function (\Mini\Core\Container $cc): \Mini\Repository\Repository {
        return new InMemoryRepository();
    });
    // توجه: یک Repository مشترک برای همه — در پروژه واقعی برای هر موجودیت یکی جدا.

    $c->instance(AuthService::class, $app->auth);
    $c->instance(Dispatcher::class, $app->events);

    // ---------------- Middlewareهای سراسری (#5) ----------------
    $app
        ->use(cors())
        ->use(securityHeaders(...))
        ->use(logging(...))
        ->use(rateLimiter(max: 100, windowMs: 60000));

    // ---------------- Controllers ----------------
    $ctl = $c->resolve(Controllers::class);

    // برای مسیرهای محافظت‌شده، middlewareها را دور handler می‌پیچیم (onion کوچک):
    $withAuth = function (callable $handler) use ($app): callable {
        return function (Context $ctx) use ($handler, $app): mixed {
            return auth($ctx, function () use ($handler, $ctx): mixed {
                return $handler($ctx);
            });
        };
    };
    $withStaff = function (callable $handler) use ($app): callable {
        return function (Context $ctx) use ($handler, $app): mixed {
            return auth($ctx, function () use ($handler, $ctx): mixed {
                return roleGuard('admin', 'editor')($ctx, function () use ($handler, $ctx): mixed {
                    return $handler($ctx);
                });
            });
        };
    };

    // ---------------- مسیرها — سبک فایل زمینه ----------------
    // عمومی:
    $app->get('/health', fn (): array => $ctl->health());
    $app->post('/register', fn (Context $ctx): array => $ctl->register($ctx));
    $app->post('/login',    fn (Context $ctx): array => $ctl->login($ctx));
    $app->post('/logout',   fn (Context $ctx): array => $ctl->logout($ctx));

    $app->get('/articles',             fn (Context $ctx): array => $ctl->listArticles($ctx));
    $app->get('/articles/{id}',       fn (Context $ctx): array => $ctl->showArticle($ctx));
    $app->get('/articles/{id}/comments', fn (Context $ctx): array => $ctl->listComments($ctx));
    $app->get('/categories',          fn (): array => $ctl->listCategories());

    // محافظت‌شده:
    $app->get('/me',                        $withAuth(fn (Context $ctx): array => $ctl->me($ctx)));
    $app->post('/articles',                 $withAuth(fn (Context $ctx): array => $ctl->createArticle($ctx)));
    $app->put('/articles/{id}',             $withAuth(fn (Context $ctx): array => $ctl->updateArticle($ctx)));
    $app->delete('/articles/{id}',          $withAuth(fn (Context $ctx): array => $ctl->deleteArticle($ctx)));
    $app->post('/articles/{id}/publish',    $withAuth(fn (Context $ctx): array => $ctl->publishArticle($ctx)));
    $app->post('/articles/{id}/like',      $withAuth(fn (Context $ctx): array => $ctl->toggleLike($ctx)));
    $app->post('/articles/{id}/comments',   $withAuth(fn (Context $ctx): array => $ctl->addComment($ctx)));
    $app->post('/categories',               $withAuth(fn (Context $ctx): array => $ctl->createCategory($ctx)));

    // فقط admin/editor:
    $app->get('/admin/dashboard',           $withStaff(fn (): array => $ctl->dashboard()));
    $app->get('/admin/comments/pending',   $withStaff(fn (): array => $ctl->pendingComments()));
    $app->patch('/comments/{id}/moderate', $withStaff(fn (Context $ctx): array => $ctl->moderateComment($ctx)));

    return $app;
}
