<?php

declare(strict_types=1);

/** قرارداد میانجی چت‌روم: تنها راه ارتباط کاربران با دنیای بیرون */
interface ChatRoomMediator
{
    /** ارسال عمومی */
    public function sendPublic(string $message, ChatUser $from): void;

    /** پیام خصوصی به یک نفر */
    public function sendPrivate(string $message, ChatUser $from, string $to): void;

    /** عضویت کاربر */
    public function join(ChatUser $user): void;
}
