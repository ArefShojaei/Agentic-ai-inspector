<?php

// AuthMiddleware: protects routes behind a valid Bearer JWT.
// میان‌افزار احراز هویت: محافظت از روت‌ها پشت یک JWT معتبر (Bearer).

declare(strict_types=1);

namespace Api\Middleware;

use Api\Core\Request;
use Api\Core\Response;
use Api\Http\Jwt;
use Api\Models\User;
use InvalidArgumentException;
use RuntimeException;

final class AuthMiddleware
{
    // Return null to let the request continue, or a Response to reject it (401).
    // برگرداندن null یعنی ادامه درخواست؛ برگرداندن Response یعنی رد آن (401).
    public static function handle(Request $request): ?Response
    {
        $token = $request->bearerToken();
        if ($token === null) {
            return Response::unauthorized('Missing bearer token.');
        }

        try {
            $payload = Jwt::decode($token, JWT_SECRET);
        } catch (InvalidArgumentException | RuntimeException $e) {
            return Response::unauthorized($e->getMessage());
        }

        // The token is valid; load the user it belongs to
        // توکن معتبر است؛ کاربرِ صاحب توکن را بارگذاری می‌کنیم
        $user = User::findById((int) ($payload->sub ?? 0));
        if ($user === null) {
            return Response::unauthorized('Unknown user.');
        }

        // Attach the user so controllers can trust it from now on
        // کاربر را الصاق می‌کنیم تا کنترلرها از این‌به بعد به آن اعتماد کنند
        $request->setUser($user);

        return null;
    }
}
