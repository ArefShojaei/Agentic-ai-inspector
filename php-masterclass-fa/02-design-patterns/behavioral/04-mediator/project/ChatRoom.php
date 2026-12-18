<?php

declare(strict_types=1);

/**
 * چت‌روم (میانجی) — تمام منطق مسیریابی پیام اینجاست:
 * چه کسی پیام بگیرد، بلاک‌ها چک شوند و اعلان‌ها چطور پخش شوند.
 */
final class ChatRoom implements ChatRoomMediator
{
    /** @var array<string, ChatUser> */
    private array $users = [];

    /** @var array<string, true> کاربران بلاک‌شده‌ی موقت */
    private array $muted = [];

    public function join(ChatUser $user): void
    {
        $this->users[$user->name] = $user;
    }

    public function mute(string $name): void
    {
        $this->muted[$name] = true;
    }

    public function unmute(string $name): void
    {
        unset($this->muted[$name]);
    }

    public function sendPublic(string $message, ChatUser $from): void
    {
        if (isset($this->muted[$from->name])) {
            echo "  سیستم: پیام «{$from->name}» تحویل نشد (کاربر بلاک است).", PHP_EOL;

            return;
        }

        foreach ($this->users as $name => $user) {
            if ($name !== $from->name) {
                $user->receive("پیام عمومی از {$from->name}: {$message}");
            }
        }
    }

    public function sendPrivate(string $message, ChatUser $from, string $to): void
    {
        $target = $this->users[$to] ?? null;

        if ($target === null) {
            echo "  سیستم: کاربر «{$to}» پیدا نشد.", PHP_EOL;

            return;
        }

        // منطق مسیریابی فقط داخل میانجی است: فرستنده از وجود بقیه بی‌خبر است
        $target->receive("پیام خصوصی از {$from->name}: {$message}");
    }
}
