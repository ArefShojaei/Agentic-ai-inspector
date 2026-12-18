<?php
// مثال ۱۵: Middleware System (#5) — Pipeline با الگوی Onion
// اجرا: php examples/15_middleware.php
//
// نکته‌ی معماری: ctx را به‌صورت «آبجکت» بین لایه‌ها می‌چرخانیم، نه آرایه.
// آبجکت‌ها در PHP by-handle پاس می‌شوند؛ یعنی وقتی middleware مقدار user
// را روی ctx می‌گذارد، همه‌ی لایه‌های بعدی همان را می‌بینند (همان کاری که
// Slim/Laravel با Request object انجام می‌دهند).

final class Context
{
    public ?array $user = null;
    public function __construct(
        public string $method,
        public string $path,
        public string $ip,
        public ?string $token = null,
    ) {}
}

final class Pipeline
{
    /** @var array<int, callable> */
    private array $middlewares = [];

    public function use(callable $mw): static
    {
        $this->middlewares[] = $mw;
        return $this;
    }

    /** Context از میان همه‌ی middlewareها به core می‌رسد */
    public function handle(Context $ctx, callable $core): mixed
    {
        $next = fn () => $core($ctx);
        // از آخر به اول می‌پیچیم — هر middleware بعدی را در closure می‌گیرد:
        foreach (array_reverse($this->middlewares) as $mw) {
            $next = fn (): mixed => $mw($ctx, $next);
        }
        return $next();
    }
}

// ---------------- middlewareهای واقعی ----------------
$logging = function (Context $ctx, callable $next): mixed {
    $start = microtime(true);
    $result = $next();
    printf("📝 %s %s → %.2fms\n", $ctx->method, $ctx->path, (microtime(true) - $start) * 1000);
    return $result;
};

$auth = function (Context $ctx, callable $next): mixed {
    if ($ctx->token === null || $ctx->token === '') {
        return "⛔ 401: ورود لازم است";              // قطع زنجیره
    }
    // چون ctx آبجکت است، این مقدار برای همه‌ی لایه‌های داخلی‌تر هم دیده می‌شود:
    $ctx->user = ['name' => 'سارا', 'role' => 'editor'];
    return $next();
};

$rateLimiter = (function () {
    $hits = [];                                       // ip → [times]
    return function (Context $ctx, callable $next) use (&$hits): mixed {
        $now = time();
        $hits[$ctx->ip] = array_values(array_filter(
            $hits[$ctx->ip] ?? [],
            fn (int $t): bool => $now - $t < 10
        ));
        if (count($hits[$ctx->ip]) >= 2) return "🚫 429: Rate limit";   // بعد از ۲ درخواست در پنجره
        $hits[$ctx->ip][] = $now;
        return $next();
    };
})();

// ---------------- سناریو ----------------
$pipeline = (new Pipeline())->use($logging)->use($rateLimiter)->use($auth);
$controller = fn (Context $ctx): string =>
    "✅ سلام {$ctx->user['name']}! (نقش: {$ctx->user['role']})";

$send = function (Context $ctx) use ($pipeline, $controller): void {
    echo $pipeline->handle($ctx, $controller), "\n\n";
};

$send(new Context('GET', '/panel', '1.1.1.1', 'abc'));          // 200
$send(new Context('GET', '/panel', '1.1.1.1', null));           // 401
$send(new Context('GET', '/panel', '2.2.2.2', 'x'));            // 200
$send(new Context('GET', '/panel', '2.2.2.2', 'x'));            // 200
$send(new Context('GET', '/panel', '2.2.2.2', 'x'));            // 429
