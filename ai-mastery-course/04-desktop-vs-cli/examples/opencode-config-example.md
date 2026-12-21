# نمونه کانفیگ: opencode.json و اتصال PHP به OpenRouter

[← بازگشت به فصل ۴](../README.md) | [درس مرتبط: روترهای هوش مصنوعی](../03-ai-routers.md)

این فایل عملی‌ترین صفحه فصل است: یک کانفیگ واقعی opencode که از طریق OpenRouter به مدل‌ها وصل می‌شود، خط‌به‌خط توضیح داده شده — به‌علاوه یک اسکریپت PHP کوتاه که مستقیم با API حرف می‌زند.

## در این درس یاد می‌گیرید

- یک فایل `opencode.json` واقعی را خط‌به‌خط می‌خوانید و هر کلید آن را می‌فهمید
- کلید API را با متغیر محیطی امن نگه می‌دارید، نه داخل کانفیگ
- یک اسکریپت PHP کوچک می‌نویسید که مستقیم با OpenRouter گفتگو می‌کند

## فایل opencode.json خط‌به‌خط

فایل زیر را در ریشه پروژه خود با نام `opencode.json` ذخیره کنید:

```json
{
  "$schema": "https://opencode.ai/config.json",
  "provider": {
    "openrouter": {
      "npm": "@ai-sdk/openai-compatible",
      "name": "OpenRouter",
      "options": {
        "baseURL": "https://openrouter.ai/api/v1",
        "apiKey": "{env:OPENROUTER_API_KEY}"
      },
      "models": {
        "anthropic/claude-sonnet-4": {}
      }
    }
  },
  "model": "openrouter/anthropic/claude-sonnet-4",
  "permission": {
    "edit": "ask",
    "bash": {
      "php -l": true,
      "composer test": true
    }
  }
}
```

حالا خط‌به‌خط:

- **`$schema`:** آدرس طرح (Schema) رسمی کانفیگ. ادیتور شما با کمک آن، خطاها و پیشنهادهای تکمیلی را موقع تایپ نشان می‌دهد.
- **`provider`:** بلوک اصلی اتصال. `openrouter` شناسه (ID) همین provider در کل فایل است و opencode با همین شناسه به این تنظیمات ارجاع می‌دهد.
- **`npm`:** پکیجی که opencode برای حرف زدن با این provider استفاده می‌کند. برای سرویس‌های سازگار با فرمت API اوپن‌ای‌آی — و OpenRouter دقیقاً همین‌طور است — این مقدار استاندارد است.
- **`name`:** نام نمایشی provider؛ چیزی که در رابط ابزار می‌بینید.
- **`options.baseURL`:** آدرس دروازه OpenRouter. تمام درخواست‌های شما به این آدرس می‌رود و OpenRouter آن را به مدل انتخابی می‌رساند.
- **`options.apiKey`:** نکته امنیتی فایل: مقدار `{env:OPENROUTER_API_KEY}` یعنی کلید را از متغیر محیطی `OPENROUTER_API_KEY` بخوان — کلید هرگز داخل فایل کانفیگ نوشته نمی‌شود و به همین دلیل می‌توانید این فایل را با خیال راحت کامیت کنید.
- **`models`:** فهرست مدل‌هایی که از این provider می‌خواهید. شناسه مدل، همان نام آن در OpenRouter است؛ می‌توانید چند مدل اضافه کنید و داخل ابزار با دستور `/models` بین‌شان جابه‌جا شوید.
- **`model`:** مدل پیش‌فرض؛ فرمت آن «شناسه‌پروایدر/شناسه‌مدل» است. هر جلسه opencode با همین مدل شروع می‌شود، مگر اینکه خودتان عوضش کنید.
- **`permission`:** تنظیمات مجوز — مهم‌ترین بخش از نظر ایمنی. مقدار `"ask"` برای `edit` یعنی ابزار قبل از ویرایش هر فایلی از شما اجازه می‌گیرد. بلوک `bash` هم فقط این دو دستور را مجاز می‌داند: `php -l` (چک سینتکس PHP) و `composer test` (اجرای تست‌ها).

دو یادداشت: اول، ساختار دقیق این فایل ممکن است بین نسخه‌های opencode کمی تغییر کند؛ مرجع نهایی همیشه مستندات رسمی opencode است. دوم، داخل ابزار دستور `/connect` برای افزودن provider جدید و `/models` برای دیدن و تعویض مدل‌هاست — همان‌هایی که در [درس ۲](../02-cli-tools.md) گفتیم.

## نمونه کد PHP: گفتگو مستقیم با OpenRouter

برای اینکه مفهوم «یک فرمت API برای همه مدل‌ها» را دستی ببینید، این اسکریپت کوتاه را اجرا کنید. کلید از متغیر محیطی می‌آید و برای عوض کردن مدل فقط نامش را تغییر می‌دهید — نه یک خط دیگر از کد:

```php
<?php
// Chat with OpenRouter API from plain PHP (no SDK)
// گفتگوی مستقیم با OpenRouter از PHP خالص، بدون هیچ پکیجی

$apiKey = getenv('OPENROUTER_API_KEY')
    or exit("Env var OPENROUTER_API_KEY is not set. / متغیر محیطی تنظیم نشده است.\n");

$payload = json_encode([
    'model'    => 'anthropic/claude-sonnet-4', // any model from openrouter.ai
    'messages' => [
        ['role' => 'system', 'content' => 'You are a senior PHP developer.'],
        ['role' => 'user',   'content' => 'Write an email validator with filter_var.'],
    ],
], JSON_UNESCAPED_UNICODE);

$context = stream_context_create(['http' => [
    'method'  => 'POST',
    'header'  => "Content-Type: application/json\r\nAuthorization: Bearer {$apiKey}\r\n",
    'content' => $payload,
]]);

$response = file_get_contents('https://openrouter.ai/api/v1/chat/completions', false, $context);
$data     = json_decode($response ?: '[]', true);

echo $data['choices'][0]['message']['content'] ?? "No response. / پاسخی دریافت نشد.\n";
```

اجرا:

```bash
export OPENROUTER_API_KEY="کلید-رسمی-شما"
php openrouter-chat.php
```

سه نکته درباره این کد: اول، این همان فرمتی است که همه مدل‌های OpenRouter با آن کار می‌کنند — اگر فردا مدل دیگری خواستید، فقط مقدار `model` را عوض می‌کنید. دوم، محدودیت‌های پلن رایگان که در [درس ۳](../03-ai-routers.md) دیدید — ۲۰ درخواست در دقیقه و ۵۰ در روز — روی این اسکریپت هم اعمال می‌شود. سوم، پیام‌ها را در این نمونه انگلیسی نوشتیم چون مدل‌ها با انگلیسی پایدارترین رفتار را دارند؛ پاسخ را با پرامپت می‌توانید فارسی بخواهید.

## تمرین

**تمرین ۱ — کانفیگ را شخصی کنید.** فایل `opencode.json` بالا را بردارید و دو تغییر بدهید: یک مدل دیگر به بلوک `models` اضافه کنید و مدل پیش‌فرض را عوض کنید. بعد داخل ابزار با `/models` بین دو مدل جابه‌جا شوید.

**تمرین ۲ — پرسش خودتان را بپرسید.** در اسکریپت PHP، پیام را به یک سؤال واقعی از پروژه خودتان تغییر دهید و یک بار اجرا کنید. خروجی را ذخیره کنید — اولین مستند «تولیدشده با API» شماست.

## جمع‌بندی

- کانفیگ opencode در فایل `opencode.json` در ریشه پروژه قرار می‌گیرد و ساختارش با `$schema` برای ادیتور قابل فهم می‌شود.
- بلوک `provider` نحوه اتصال به OpenRouter را تعیین می‌کند: آدرس دروازه، پکیج گفتگو و فهرست مدل‌ها.
- کلید API با `{env:OPENROUTER_API_KEY}` از متغیر محیطی خوانده می‌شود — هیچ‌وقت داخل فایل کانفیگ یا کد نوشته نمی‌شود.
- `model` مدل پیش‌فرض را با فرمت «شناسه‌پروایدر/شناسه‌مدل» تعیین می‌کند و تعویض آن یعنی عوض کردن یک خط.
- بلوک `permission` ایمنی جلسه را می‌سازد: ویرایش با اجازه، و اجرای فقط دستورهای مجاز مثل `php -l` و `composer test`.
- همین فرمت API در PHP خالص هم قابل استفاده است — اسکریپت بالا بدون هیچ پکیجی با OpenRouter حرف می‌زند.
- ساختار کانفیگ را همیشه با مستندات رسمی opencode تطبیق دهید؛ این نمونه نقطه شروع است، نه قانون جاودان.
