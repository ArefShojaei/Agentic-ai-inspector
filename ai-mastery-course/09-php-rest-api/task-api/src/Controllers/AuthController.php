<?php

// AuthController: register, login and "who am I" endpoints.
// کنترلر احراز هویت: ثبت‌نام، ورود و «من کی‌ام».

declare(strict_types=1);

namespace Api\Controllers;

use Api\Core\Request;
use Api\Core\Response;
use Api\Core\Validator;
use Api\Http\Jwt;
use Api\Models\User;

final class AuthController
{
    // POST /api/register — create a user, answer 201
    // POST /api/register — ساخت کاربر، پاسخ 201
    public function register(Request $request): Response
    {
        $data = $request->body();

        $errors = Validator::validate($data, [
            'name' => 'required|max:100',
            'email' => 'required|email|max:255',
            // bcrypt ignores bytes after 72, so longer passwords are pointless
            // bcrypt بعد از ۷۲ بایت را نادیده می‌گیرد؛ رمز بلندتر بی‌فایده است
            'password' => 'required|min:8|max:72',
        ]);
        if ($errors !== []) {
            return Response::unprocessable($errors);
        }

        // Email must be unique; tell the client clearly if it is not
        // ایمیل باید یکتا باشد؛ اگر نبود، شفاف به کلاینت بگویید
        if (User::findByEmail($data['email']) !== null) {
            return Response::unprocessable(['email' => ['email is already registered.']]);
        }

        // Never store plain passwords: hash with bcrypt (PASSWORD_DEFAULT)
        // هرگز رمز خام ذخیره نکنید: با bcrypt هش کنید (PASSWORD_DEFAULT)
        $user = User::create($data['name'], $data['email'], $data['password']);

        return Response::created(['user' => self::present($user)]);
    }

    // POST /api/login — verify credentials, answer with a JWT
    // POST /api/login — بررسی اعتبارنامه‌ها، پاسخ با یک JWT
    public function login(Request $request): Response
    {
        $data = $request->body();

        $errors = Validator::validate($data, [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if ($errors !== []) {
            return Response::unprocessable($errors);
        }

        $user = User::findByEmail($data['email']);

        // Same message for "no such user" and "wrong password" (no user enumeration)
        // پیام یکسان برای «کاربر نیست» و «رمز غلط» (بدون افشای وجود کاربر)
        if ($user === null || !password_verify($data['password'], $user['password_hash'])) {
            return Response::unauthorized('Invalid email or password.');
        }

        $token = Jwt::encode(
            ['sub' => (string) $user['id'], 'email' => $user['email']],
            JWT_SECRET,
            JWT_TTL
        );

        return Response::ok([
            'token' => $token,
            'token_type' => 'Bearer',
            'expires_in' => JWT_TTL,
        ]);
    }

    // GET /api/me — the current user (attached by AuthMiddleware)
    // GET /api/me — کاربر جاری (که توسط AuthMiddleware الصاق شده)
    public function me(Request $request): Response
    {
        return Response::ok(['user' => self::present($request->user())]);
    }

    // Whitelist output fields; password_hash must never leave the API
    // فیلدهای خروجی را فهرست سفید می‌کنیم؛ password_hash هرگز نباید خارج شود
    private static function present(array $user): array
    {
        return [
            'id' => (int) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'created_at' => $user['created_at'],
        ];
    }
}
