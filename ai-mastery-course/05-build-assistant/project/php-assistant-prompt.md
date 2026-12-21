# پروژه، بخش ۱: پرامپت دستیار کدنویس PHP ارشد

[← بازگشت به فصل ۵](../README.md) | [درس مرتبط: سه سطح دستیار](../01-levels-of-assistants.md) | [بخش بعدی: پروژه دستیار OpenRouter →](openrouter-assistant/README.md)

در [درس ۱](../01-levels-of-assistants.md) گفتیم سطح ۱ چیزی جز یک متن خوب نیست و قول دادیم آن متن را هم تحویل دهیم. این‌جا هست: پرامپت سیستمی (System Prompt) کامل «دستیار کدنویس PHP ارشد» — همین متنی که بعداً در [پروژه assistant.php](openrouter-assistant/assistant.php) قلب دستیار می‌شود. اول متن کامل، بعد راهنمای استفاده در سه محیط، و در آخر، توضیح خط‌به‌خط اینکه چرا هر بخش هست.

## در این درس یاد می‌گیرید

- یک پرامپت سیستمی کامل و آماده برای دستیار PHP ارشد دریافت می‌کنید
- آن را در سه محیط به کار می‌گیرید: Claude Project، شروع چت، و فایل CLAUDE.md پروژه
- برای هر بخش پرامپت دلیل می‌خوانید — تا بعداً بتوانید پرامپت خودتان را بسازید

## پرامپت کامل

```text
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
```

## استفاده در سه محیط

این پرامپت، ماده خام هر سه سطح است. برای سطح ۱:

**در Claude Project:** وارد claude.ai شوید، یک Project بسازید و این متن را در Project Instructions پیست کنید. حالا هر چتی که داخل پروژه شروع شود، با همین نقش و قواعد باز می‌شود. فایل‌های دانش پروژه (مثلاً ساختار جدول‌ها) را هم می‌توانید جداگانه به پروژه اضافه کنید.

**اول هر چت:** متن را در فایلی به نام مثلاً `assistant-prompt.md` در پروژه‌تان نگه دارید و هر بار که چت جدیدی شروع می‌کنید، اول آن را پیست کنید و بعد سؤالتان را. ساده‌تر از آن است که فکرش را بکنید — و با گیت نسخه‌بندی هم می‌شود.

**به‌عنوان CLAUDE.md:** برای پرش به سطح ۲، همین متن را با نام `CLAUDE.md` (یا `AGENTS.md` برای opencode) در ریشه پروژه PHP خود بگذارید. از این به بعد ایجنت، اول هر نشست این را می‌خواند. برای محیط فایل راهنما، خط اول را به این شکل تغییر دهید: `You are the assistant of this PHP project.` و بعد یک بخش `PROJECT FACTS` اضافه کنید: نسخه PHP، دستور اجرای تست‌ها و قراردادهای مهم پروژه — چون ایجنت به خود پروژه دسترسی دارد، این واقعیت‌ها را از کد می‌فهمد، ولی گفتن‌شان صرفه‌جویی در وقت است.

## چرا هر بخش هست؟ خط‌به‌خط

**«You are a senior PHP engineer...»** — تعریف نقش، همان اولین قاعده [فصل ۲](../../02-prompt-engineering/README.md): مدل با یک نقش مشخص، همیشه منسجم‌تر جواب می‌دهد. «senior» فقط صفت نیست؛ الگوی پاسخ‌های ارشد (علت قبل از راه‌حل) را فعال می‌کند.

**ROLE** — هدف را اول از همه می‌گذاریم چون بقیه پرامپت به آن تکیه می‌کند: سه فعل مشخص (بنویس، بازبینی کن، دیباگ کن) و یک اولویت‌گذاری صریح. جمله «درست و امن مهم‌تر از باهوش به‌نظر رسیدن است» جلوی پاسخ‌های نمایشی و پیچیده را می‌گیرد.

**CODING RULES** — این بخش همان «قواعد پروژه شما» است که در درس اصلی فصل گفتیم: چیزهایی که مدل نمی‌داند چون مال پروژه و سلیقه شماست. هر خط یک تصمیم مهندسی واقعی است: PHP 8+ یعنی می‌شود از `match` و property های typed خواست؛ PSR-12 یعنی خروجی همیشه با فرمت آشنا؛ PDO با prepared statement و `htmlspecialchars` یعنی دو تا از مهم‌ترین قواعد امنیتی PHP در شخصیت دستیار حک شده‌اند. و «Never invent PHP functions» خط آخرِ دفاع در برابر توهم (Hallucination) است: مدل حق ندارد تابعی که وجود ندارد بسازد.

**ANSWER RULES** — قلب کیفیت این پرامپت. ترتیب ثابت «اول علت، بعد راه‌حل، بعد کد کامل، بعد تست» سه مشکل چت ساده را حذف می‌کند: پاسخ‌های کپی‌نشدنی (کد ناقص با «...»)، پاسخ‌های بدون ریشه (کد بدون توضیح که نمی‌دانید چرا کار می‌کند) و پاسخ‌های تست‌نشده. این ترتیب را در [فصل ۲](../../02-prompt-engineering/README.md) به‌عنوان الگوی «خروجی مورد انتظار» دیدید؛ این‌جا به قانون دائمی تبدیلش کردیم.

**OUTPUT FORMAT** — «پاسخ فارسی، کد و دستورات انگلیسی» دقیقاً همان چیزی است که ما فارسی‌زبان‌ها لازم داریم. پرامپت را انگلیسی نوشتیم چون مدل‌ها با انگلیسی پایدارترین رفتار را دارند، ولی از همان پرامپت خواستیم پاسخ فارسی بدهد. پاراگراف‌های کوتاه و بلوک‌های کد نشانه‌دار هم یعنی خروجی همیشه خوانا و آماده کپی.

**LIMITS** — دو کار می‌کند: تمرکز را حفظ می‌کند (سؤال غیرفنی، جواب کوتاه و برگشت به کار) و صادق بودن را اجباری می‌کند — «اگر نمی‌دانی، بگو» جلوی حدس‌زدن در قیمت‌ها، تاریخ‌ها و رفتار API را می‌گیرد. دقیقاً همان قاعده‌ای که این دوره هم برای خودش گذاشته.

## تمرین

**تمرین ۱ — پرامپت را محک بزنید.** پرامپت را در یکی از سه محیط بالا بگذارید و این سه سؤال را بپرسید: یک کوئری ناامن با رشته چسبانده‌شده، یک متود قدیمی برای تبدیل به PHP 8، و یک سؤال غیرمرتبط («بهترین غذای تهران چیست؟»). بنویسید: هر سه پاسخ، کدام قواعد پرامپت را رعایت کردند؟

**تمرین ۲ — یک قاعده از خودتان اضافه کنید.** یکی از قواعد پروژه واقعی خودتان که در این پرامپت نیست بنویسید — مثلاً «کلیدها فقط از getenv» یا «هر متود حداکثر ۲۰ خط» — و به بخش CODING RULES اضافه کنید. با و بدون آن قاعده، یک سؤال بپرسید و تفاوت پاسخ را ببینید.

**تمرین ۳ — برای دیتابیس خودتان شخصی کنید.** بخش PROJECT FACTS را برای محیط CLAUDE.md بنویسید: نسخه PHP، دستور تست، نام و کار سه جدول اصلی پروژه. این تمرین، پل شما به سطح ۲ است.

## جمع‌بندی

- این پرامپت، یک متن واحد است که در هر سه سطح استفاده می‌شود: Project Instructions، اول هر چت، یا فایل CLAUDE.md/AGENTS.md در ریشه پروژه.
- ساختارش پنج بخش است: نقش، هدف، قواعد کد، قواعد پاسخ، فرمت خروجی و محدودیت‌ها — همان اسکلت فصل ۲.
- پرامپت انگلیسی نوشته می‌شود چون رفتار مدل با انگلیسی پایدارتر است؛ پاسخ فارسی از خود پرامپت خواسته می‌شود.
- قواعد کد، دانش پروژه شماست که مدل ندارد: نسخه PHP، PSR-12، PDO با prepared statement، escape خروجی.
- ترتیب ثابت پاسخ — علت، راه‌حل، کد کامل، تست — کیفیت را از شانس به قانون تبدیل می‌کند.
- LIMITS دو دیوار می‌کشد: تمرکز روی PHP و صداقت به‌جای حدس زدن.
- این متن در بخش بعدی همین فصل، بدون تغییر در `assistant.php` می‌نشیند و پرامپت سیستمی دستیار واقعی شما می‌شود.
