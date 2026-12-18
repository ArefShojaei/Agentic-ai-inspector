<?php

/**
 * ربات تلگرام (Telegram Bot)
 * ------------------------------
 * سه بخش:
 *   TelegramClient → ارسال فراخوانی‌های API متد Bot (sendMessage, getUpdates...)
 *   Update/CommandRouter → پردازش پیام ورودی و مسیریابی به /commands
 *   BotController      → منطق ربات‌های واقعی: /start, /post, پشتیبانی
 *
 * نحوه‌ی کار ربات واقعی:
 *   ۱) BotFather توکن می‌دهد
 *   ۲) getUpdates (polling) یا Webhook (سبک‌تر) پیام‌ها را می‌آورد
 *   ۳) هر پیام به CommandRouter می‌رود → متد کنترلر اجرا می‌شود
 *
 * نکته‌ی معماری:
 *   TransportInterface جدا شده تا در دمو/تست HTTP واقعی نزنیم؛
 *   HttpTransport واقعی با cURL است (در پروژه‌ی واقعی فعال کنید).
 *   این یعنی « Ports & Adapters »: منطق از زیرساخت مستقل است.
 */

declare(strict_types=1);

namespace App\Telegram;

/**
 * مسیریاب دستورات (Command Router)
 *
 * پیام "/start" → متد start()
 * پیام "/post 5" → متد post(arg=5)
 * callback "like:5" → متد onLike(5)
 *
 * ثبت دستورها با attribute یا آرایه — این‌جا با آرایه ساده:
 *   $router->register('start', [$controller, 'start']);
 */
final class CommandRouter
{
    /** @var array<string, callable> */
    private array $commands = [];

    /** @var array<string, callable> callback data → handler (regex key) */
    private array $callbacks = [];

    /** @var callable|null fallback وقتی هیچ دستوری match نشد */
    private $fallback = null;

    public function register(string $command, callable $handler): self
    {
        $this->commands[$command] = $handler;
        return $this;
    }

    /** الگوی callback مثل 'like:(\d+)' */
    public function onCallback(string $pattern, callable $handler): self
    {
        $this->callbacks[$pattern] = $handler;
        return $this;
    }

    public function fallback(callable $handler): self
    {
        $this->fallback = $handler;
        return $this;
    }

    /**
     * پردازش یک update — دستور را پیدا و اجرا کن.
     * خروجی: نتیجه‌ی handler یا null اگر match نبود.
     */
    public function dispatch(TelegramUpdate $update): mixed
    {
        // اول callback چک شود (اولویت)
        if ($update->isCallback()) {
            foreach ($this->callbacks as $pattern => $handler) {
                if (preg_match('#^' . $pattern . '$#', (string) $update->callbackData, $matches)) {
                    array_shift($matches); // کل match حذف؛ فقط گروه‌ها بمانند
                    return $handler($update, ...$matches);
                }
            }
            return null;
        }

        if ($update->isMessage()) {
            $text = trim($update->text);

            // دستور همیشه با / شروع می‌شود: /post 5
            if (str_starts_with($text, '/')) {
                $parts = preg_split('/\s+/', substr($text, 1)) ?: [];
                $command = strtolower((string) ($parts[0] ?? ''));
                $argument = isset($parts[1]) ? implode(' ', array_slice($parts, 1)) : null;

                if (isset($this->commands[$command])) {
                    return ($this->commands[$command])($update, $argument);
                }
            }

            if ($this->fallback !== null) {
                return ($this->fallback)($update);
            }
        }

        return null;
    }
}
