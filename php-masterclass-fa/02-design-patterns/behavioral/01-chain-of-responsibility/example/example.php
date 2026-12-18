<?php

declare(strict_types=1);

/**
 * دموی مینیمال الگوی زنجیره‌ی مسئولیت (Chain of Responsibility)
 * چند پردازشگر ساده که هر کدام یا درخواست را می‌پذیرد یا به بعدی می‌سپارد.
 * اجرا: php example/example.php
 */

// یک درخواست ساده فقط با یک شماره‌ی سطح دسترسی
final class Request
{
    public function __construct(
        public readonly string $user,
        public readonly int $level,
    ) {
    }
}

// قرارداد مشترک هر حلقه از زنجیره
abstract class Handler
{
    public function __construct(
        private ?Handler $next = null, // حلقه‌ی بعدی؛ nullable چون آخرین حلقه ادامه ندارد
    ) {
    }

    /** نقطه‌ی ورود عمومی — الگوریتم مشترک زنجیره */
    public function handle(Request $request): string
    {
        // اگر این حلقه نتوانست جواب دهد، به بعدی بسپار
        if ($result = $this->process($request)) {
            return $result;
        }

        return $this->next?->handle($request)
            ?? 'هیچ پردازشگری درخواست را نپذیرفت.';
    }

    /** منطق اختصاصی هر حلقه — خروجی null یعنی «کار من نیست» */
    abstract protected function process(Request $request): ?string;
}

// حلقه‌ی ۱: فقط کاربران مهمان را می‌پذیرد
final class GuestHandler extends Handler
{
    protected function process(Request $request): ?string
    {
        return $request->level === 0 ? "«{$request->user}» به‌عنوان مهمان پذیرفته شد." : null;
    }
}

// حلقه‌ی ۲: کاربران عادی
final class MemberHandler extends Handler
{
    protected function process(Request $request): ?string
    {
        return $request->level === 1
            ? "«{$request->user}» به‌عنوان عضو پذیرفته شد."
            : null;
    }
}

// حلقه‌ی ۳: مدیران
final class AdminHandler extends Handler
{
    protected function process(Request $request): ?string
    {
        return $request->level === 9
            ? "«{$request->user}» به‌عنوان مدیر پذیرفته شد."
            : null;
    }
}

// ----------------- ساخت زنجیره و اجرا -----------------

// ترتیب مهم است: مهمان → عضو → مدیر
$chain = new GuestHandler(
    new MemberHandler(
        new AdminHandler()
    )
);

$requests = [
    new Request('سارا', 0),
    new Request('علی', 1),
    new Request('مدیر سایت', 9),
    new Request('ناشناس', 5), // هیچ حلقه‌ای نمی‌پذیرد
];

foreach ($requests as $request) {
    echo $chain->handle($request), PHP_EOL;
}
