<?php

declare(strict_types=1);

/** کاربر چت‌روم (همکار) — فقط میانجی را می‌شناسد، نه بقیه‌ی کاربران را */
final class ChatUser
{
    public function __construct(
        private readonly ChatRoomMediator $room,
        public readonly string $name,
    ) {
    }

    /** عضویت در همان لحظه‌ی ساخت */
    public function register(): void
    {
        $this->room->join($this);
    }

    public function sayPublic(string $message): void
    {
        $this->room->sendPublic($message, $this);
    }

    public function sayPrivate(string $message, string $to): void
    {
        $this->room->sendPrivate($message, $this, $to);
    }

    public function receive(string $message): void
    {
        echo "  [{$this->name}] دریافت: {$message}", PHP_EOL;
    }
}
