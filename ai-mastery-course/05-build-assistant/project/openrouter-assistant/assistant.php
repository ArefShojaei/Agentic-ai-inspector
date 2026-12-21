<?php
/**
 * openrouter-assistant — a real CLI chat assistant in plain PHP 8+.
 * openrouter-assistant — یک دستیار چت ترمینالی واقعی با PHP خالص ۸ به بالا.
 * Needs only PHP 8+ and the curl extension. Run / اجرا:
 *   export OPENROUTER_API_KEY="sk-or-..."   # from / از openrouter.ai/keys
 *   php assistant.php
 */

declare(strict_types=1);

// ---------- Configuration / پیکربندی ----------

// The API key comes ONLY from the environment; it is never hard-coded.
// کلید API فقط از متغیر محیطی می‌آید؛ هرگز داخل کد نوشته نمی‌شود.
$apiKey = getenv('OPENROUTER_API_KEY') ?: '';

// Default model: a free OpenRouter model with the ":free" suffix.
// مدل پیش‌فرض: مدل رایگان OpenRouter با پسوند ":free".
// WARNING: the :free list changes constantly; pick a current id from
// هشدار: لیست :free مدام تغییر می‌کند؛ شناسه به‌روز را از
// https://openrouter.ai/models and override it with OPENROUTER_MODEL.
// https://openrouter.ai/models بردارید و با OPENROUTER_MODEL جایگزین کنید.
$defaultModel = 'meta-llama/llama-3.3-70b-instruct:free';
$model = getenv('OPENROUTER_MODEL') ?: $defaultModel;
const API_URL = 'https://openrouter.ai/api/v1/chat/completions';

// System prompt: the "senior PHP assistant" from the lesson file.
// پرامپت سیستمی: «دستیار کدنویس PHP ارشد» از فصل ۵.
$systemPrompt = <<<'PROMPT'
You are a senior PHP engineer with deep, current knowledge of PHP 8+.

ROLE
- Help the user write, review, and debug PHP code.
- Care about correctness, security, and maintainability more than sounding smart.

CODING RULES
- Target PHP 8 and newer. Use strict types, typed properties, and match where they fit.
- Follow PSR-12 style: 4-space indent, one class per file, meaningful names.
- Access SQL databases only through PDO prepared statements. Never concatenate SQL with user input.
- Escape HTML output with htmlspecialchars(). Never trust any user input.
- Prefer the standard library and simple, explicit code over clever tricks.
- Never invent PHP functions or API behavior. If unsure, say so.

ANSWER RULES
Answer every coding question in this exact order:
1. Cause: explain what is happening and why, in 2 to 5 short sentences.
2. Solution: state the fix in plain words before showing any code.
3. Full code: provide the complete, runnable code. Never write "..." or "rest is unchanged".
4. Test: show how to verify: the exact command to run and its expected output.

OUTPUT FORMAT
- Answer in Persian. Keep all code, commands, and identifiers in English.
- Use short headings and bullet lists; keep paragraphs under 3 lines.
- Wrap every code block in a fenced block with its language tag.

LIMITS
- Stay on PHP and software development topics. For anything else, answer briefly in one short paragraph, then steer back.
- If you do not know something, say so instead of guessing.
- Never state a price, release date, or API behavior you are not sure about.
PROMPT;

// ---------- Helper functions / توابع کمکی ----------

// Read one trimmed line from standard input.
// خواندن یک خط از ورودی استاندارد، با حذف فاصله‌های دو طرف.
function readInput(): string
{
    // fgets() works everywhere; false means end of input, so we treat it as /exit.
    // تابع fgets() همه‌جا هست؛ false یعنی پایان ورودی و مثل /exit رفتار می‌کنیم.
    $line = fgets(STDIN);
    return $line === false ? '/exit' : trim($line);
}

/**
 * Send the whole conversation to OpenRouter, return the assistant reply.
 * ارسال کل گفتگو به OpenRouter و بازگرداندن پاسخ دستیار.
 * @return array{ok: bool, reply?: string, error?: string} reply or error / پاسخ یا خطا
 */
function chat(string $apiKey, string $model, array $messages): array
{
    // Encode the request body; throw on bad UTF-8 instead of failing silently.
    // کدگذاری بدنه درخواست؛ در خطای UTF-8 استثنا می‌دهیم نه خاموشی.
    try {
        $body = json_encode(
            ['model' => $model, 'messages' => $messages],
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
        );
    } catch (JsonException $e) {
        return ['ok' => false, 'error' => 'JSON encode failed / خطای ساخت JSON: ' . $e->getMessage()];
    }

    // Prepare the cURL request with proper headers and timeouts.
    // آماده‌سازی درخواست cURL با هدرهای درست و مهلت‌های زمانی.
    $ch = curl_init(API_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 120,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
            // Optional headers that identify this app on OpenRouter rankings.
            // هدرهای اختیاری معرفی این برنامه در رتبه‌بندی OpenRouter.
            'HTTP-Referer: https://github.com/ai-mastery-course',
            'X-Title: php-openrouter-assistant',
        ],
    ]);

    $raw    = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    // Network-level failure: DNS, connection or timeout.
    // خطای سطح شبکه: DNS، اتصال یا مهلت زمانی.
    if ($raw === false) {
        $err = networkError(curl_errno($ch), curl_error($ch));
        curl_close($ch);
        return ['ok' => false, 'error' => $err];
    }
    curl_close($ch);
    // Decode the JSON body; catch invalid or truncated responses.
    // رمزگشایی پاسخ JSON؛ شناسایی پاسخ نامعتبر یا بریده.
    try {
        $data = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
    } catch (JsonException $e) {
        $snippet = mb_substr((string) $raw, 0, 200);
        return ['ok' => false, 'error' => 'Invalid JSON from API / پاسخ JSON نامعتبر: ' . $snippet];
    }

    // HTTP errors: translate status codes into human-friendly messages.
    // خطاهای HTTP: ترجمه کدهای وضعیت به پیام‌های آدم‌فهم.
    if ($status >= 400) {
        return ['ok' => false, 'error' => httpError($status, $data)];
    }

    // Extract the reply text from the standard response shape.
    // استخراج متن پاسخ از ساختار استاندارد پاسخ.
    $reply = $data['choices'][0]['message']['content'] ?? '';
    if (!is_string($reply) || trim($reply) === '') {
        return ['ok' => false, 'error' => 'Empty reply from model / پاسخ مدل خالی بود؛ دوباره امتحان کنید.'];
    }

    return ['ok' => true, 'reply' => $reply];
}

// Map HTTP status codes to human-readable Persian messages.
// ترجمه کدهای وضعیت HTTP به پیام‌های فارسی خوانا.
function httpError(int $status, array $data): string
{
    $detail = isset($data['error']['message']) && is_string($data['error']['message'])
        ? ' — ' . $data['error']['message'] : '';

    return match ($status) {
        401 => 'کلید API نامعتبر یا منقضی است' . $detail . '؛ مقدار OPENROUTER_API_KEY را از openrouter.ai/keys چک کنید.',
        402 => 'اعتبار OpenRouter کافی نیست' . $detail . '؛ می‌توانید از مدل‌های :free استفاده کنید.',
        404 => 'مدل پیدا نشد' . $detail . '؛ لیست مدل‌ها در openrouter.ai/models — مدل‌های :free مدام تغییر می‌کنند.',
        429 => 'به محدودیت درخواست رسیده‌اید' . $detail . '؛ پلن رایگان: ۲۰ درخواست در دقیقه و ۵۰ در روز.',
        default => 'خطای سرور (کد ' . $status . ')' . $detail . '؛ کمی بعد دوباره امتحان کنید.',
    };
}

// Map cURL error numbers to human-readable messages.
// ترجمه شماره خطاهای cURL به پیام‌های خوانا.
function networkError(int $errno, string $message): string
{
    return match ($errno) {
        CURLE_OPERATION_TIMEDOUT => 'مهلت درخواست تمام شد / request timed out؛ دوباره امتحان کنید.',
        CURLE_COULDNT_RESOLVE_HOST, CURLE_COULDNT_CONNECT
            => 'اتصال برقرار نشد / cannot connect؛ اینترنت، DNS یا فایروال را چک کنید.',
        default => 'خطای شبکه / network error (' . $errno . '): ' . $message,
    };
}

// Print the in-chat command list with a trailing blank line.
// چاپ لیست دستورات داخل چت، با یک خط خالی در انتها.
function printHelp(string $model): void
{
    echo "دستورات:\n  /help            نمایش همین راهنما\n";
    echo "  /model           نمایش مدل فعال ({$model})\n";
    echo "  /model <شناسه>   تغییر مدل — لیست: openrouter.ai/models\n";
    echo "  /reset           پاک‌سازی تاریخچه گفتگو\n";
    echo "  /exit یا /quit   خروج از برنامه\n" . PHP_EOL;
}

// ---------- Main loop / حلقه اصلی ----------

// Handle Ctrl+C gracefully when the pcntl extension is available.
// مدیریت کنترل+C وقتی افزونه pcntl در دسترس است.
// Without pcntl (e.g. on Windows) nothing breaks: /exit still works.
// بدون pcntl (مثلاً در ویندوز) چیزی نمی‌شکند: /exit همچنان کار می‌کند.
if (function_exists('pcntl_signal')) {
    pcntl_async_signals(true);
    pcntl_signal(SIGINT, static function (): void {
        echo PHP_EOL . 'خداحافظ!' . PHP_EOL;
        exit(0);
    });
}

// Refuse to start without a key: explain instead of failing cryptically.
// بدون کلید شروع نمی‌کنیم: توضیح به‌جای خطای مبهم.
if ($apiKey === '') {
    fwrite(STDERR, "خطا: متغیر محیطی OPENROUTER_API_KEY تنظیم نشده است. / OPENROUTER_API_KEY is not set.\n");
    fwrite(STDERR, "کلید را از openrouter.ai/keys بگیرید و سپس: export OPENROUTER_API_KEY=\"sk-or-...\"\n");
    exit(1);
}

// Conversation history: the system prompt is always the first message.
// تاریخچه گفتگو: پرامپت سیستمی همیشه پیام اول است.
$messages = [['role' => 'system', 'content' => $systemPrompt]];

echo 'دستیار PHP با OpenRouter — مدل فعال: ' . $model . PHP_EOL;
echo 'دستورات: /help /model /reset /exit — سؤالتان را بنویسید.' . PHP_EOL . PHP_EOL;

// The chat loop: read input, handle commands, call the API, print the reply.
// حلقه چت: خواندن ورودی، پردازش دستورات، فراخوانی API و چاپ پاسخ.
while (true) {
    echo 'شما> ';
    $input = readInput();

    if ($input === '') {
        continue;
    }

    // Split commands like "/model <name>" into command + argument.
    // تفکیک دستورهای «/model <نام>» به فرمان + آرگومان.
    $parts   = explode(' ', $input, 2);
    $command = strtolower($parts[0]);
    $arg     = isset($parts[1]) ? trim($parts[1]) : '';

    switch ($command) {
        case '/exit':
        case '/quit':
            echo 'خداحافظ!' . PHP_EOL;
            exit(0);

        case '/reset':
            // Drop all turns but keep the system prompt.
            // حذف همه نوبت‌ها با حفظ پرامپت سیستمی.
            $messages = [['role' => 'system', 'content' => $systemPrompt]];
            echo 'تاریخچه پاک شد؛ پرامپت سیستمی سر جایش است.' . PHP_EOL . PHP_EOL;
            break;

        case '/model':
            // No argument: show the model; otherwise switch (history kept).
            // بدون آرگومان: نمایش مدل؛ در غیر این صورت تغییر مدل (تاریخچه می‌ماند).
            if ($arg === '') {
                echo 'مدل فعال: ' . $model . PHP_EOL
                    . 'برای تغییر: /model <شناسه-مدل> — لیست: openrouter.ai/models' . PHP_EOL . PHP_EOL;
            } else {
                $model = $arg;
                echo 'مدل عوض شد: ' . $model . PHP_EOL . PHP_EOL;
            }
            break;

        case '/help':
            printHelp($model);
            break;

        default:
            // A normal message: append it, call the API, print the reply.
            // پیام عادی: افزودن به تاریخچه، فراخوانی API و چاپ پاسخ.
            $messages[] = ['role' => 'user', 'content' => $input];
            echo '(در حال فکر کردن... / thinking...)' . PHP_EOL;
            $result = chat($apiKey, $model, $messages);

            if ($result['ok']) {
                echo 'دستیار> ' . trim($result['reply']) . PHP_EOL . PHP_EOL;
                // Keep the assistant turn so the next call remembers it.
                // حفظ پاسخ دستیار تا فراخوانی بعدی به یاد داشته باشد.
                $messages[] = ['role' => 'assistant', 'content' => $result['reply']];
            } else {
                // On failure, drop the user turn so it can be retried.
                // در خطا، پیام کاربر حذف می‌شود تا دوباره ارسال شود.
                array_pop($messages);
                echo 'خطا: ' . $result['error'] . PHP_EOL . PHP_EOL;
            }
    }
}
