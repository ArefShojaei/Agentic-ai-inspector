<?php

declare(strict_types=1);

namespace Mini\Middleware;

use Mini\Http\Context;

/**
 * Middlewareهای آماده — هر کدام یک سیستم از فایل زمینه:
 * Logger #225 · RateLimiter #39 · CORS #43 · SecurityHeaders #44 · Auth #21 · RoleGuard #35
 */

/** Logger (#225) */
function logging(Context $ctx, callable $next): mixed
{
    $start = microtime(true);
    $result = $next();
    $ms = (microtime(true) - $start) * 1000;
    $ctx->app->log('info', sprintf(
        '%s %s → %d (%.2fms)',
        $ctx->request->method,
        $ctx->request->path,
        $ctx->response->getStatus(),
        $ms
    ));
    return $result;
}

/** Rate Limiter (#39) — factory تا بتوانیم max/window را تنظیم کنیم */
function rateLimiter(int $max = 100, int $windowMs = 60000): callable
{
    $hits = [];
    return function (Context $ctx, callable $next) use (&$hits, $max, $windowMs): mixed {
        $now = (int) (microtime(true) * 1000);
        $ip = $ctx->request->ip;
        $hits[$ip] = array_values(array_filter(
            $hits[$ip] ?? [],
            fn (int $t): bool => $now - $t < $windowMs
        ));
        if (count($hits[$ip]) >= $max) {
            return $ctx->response->status(429)->json(['error' => 'تعداد درخواست بیش از حد مجاز']);
        }
        $hits[$ip][] = $now;
        return $next();
    };
}

/** CORS Manager (#43) */
function cors(string $origins = '*'): callable
{
    return function (Context $ctx, callable $next) use ($origins): mixed {
        $ctx->response->header('access-control-allow-origin', $origins);
        $ctx->response->header('access-control-allow-headers', 'content-type,x-auth-token');
        $ctx->response->header('access-control-allow-methods', 'GET,POST,PUT,PATCH,DELETE,OPTIONS');
        if ($ctx->request->method === 'OPTIONS') {
            return $ctx->response->status(204)->text('');
        }
        return $next();
    };
}

/** Security Headers (#44) */
function securityHeaders(Context $ctx, callable $next): mixed
{
    $result = $next();
    $ctx->response
        ->header('x-content-type-options', 'nosniff')
        ->header('x-frame-options', 'DENY')
        ->header('referrer-policy', 'no-referrer');
    return $result;
}

/** Authentication (#21) — ctx->user را پر می‌کند */
function auth(Context $ctx, callable $next): mixed
{
    $token = $ctx->request->header('x-auth-token')
        ?? preg_replace('/^Bearer\s+/i', '', $ctx->request->header('authorization') ?? '') ?: null;
    if ($token === null || $token === '') {
        return $ctx->response->status(401)->json(['error' => 'برای این مسیر باید وارد شوید']);
    }
    $user = $ctx->app->auth->check($token);            // Token Manager (#28)
    if ($user === null) {
        return $ctx->response->status(401)->json(['error' => 'توکن نامعتبر یا منقضی است']);
    }
    $ctx->user = $user;
    return $next();
}

/** Role Guard — فقط نقش‌های مجاد (مثل admin) */
function roleGuard(string ...$roles): callable
{
    return function (Context $ctx, callable $next) use ($roles): mixed {
        if ($ctx->user === null || !in_array($ctx->user['role'], $roles, true)) {
            return $ctx->response->status(403)->json(['error' => 'نقش شما برای این عملیات کافی نیست']);
        }
        return $next();
    };
}
