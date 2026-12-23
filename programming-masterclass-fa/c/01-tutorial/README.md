# آموزش جامع زبان C — ویژهٔ توسعه‌دهندگان متوسط

این سند برای کسی نوشته شده که یک زبان سطح‌بالا (Python، Java، Go، …) را بلد است و می‌خواهد C را نه فقط «بنویسد» بلکه «بفهمد». در سراسر این آموزش، تمرکز روی **چیزهایی است که C از زبان‌های دیگر ندارد** یا برعکس، چیزهایی که فقط در C دیده می‌شوند: pointer، حافظهٔ دستی، undefined behavior، نزدیکی به سیستم‌عامل و سخت‌افزار.

> **نحوهٔ استفاده:** هر فصل متن توضیحی دارد، بعد کد کامل قابل‌اجرا، و در انتها به فایل‌های `examples/` ارجاع می‌دهد که باید خودتان کامپایل و اجرا کنید:
> ```bash
> cd 01-tutorial/examples
> gcc -Wall -Wextra -g ch01_hello.c -o ch01 && ./ch01
> ```

## فهرست فصل‌ها

1. [معرفی C و اولین برنامه](#فصل-۱-معرفی-c-و-اولین-برنامه)
2. [متغیرها، انواع داده و عملگرها](#فصل-۲-متغیرها-انواع-داده-و-عملگرها)
3. [کنترل جریان](#فصل-۳-کنترل-جریان)
4. [توابع و ساختار پروژه](#فصل-۴-توابع-و-ساختار-پروژه)
5. [آرایه‌ها و رشته‌ها](#فصل-۵-آرایه-ها-و-رشته-ها)
6. [Pointer ها — قلب C](#فصل-۶-pointer-ها-قلب-c)
7. [مدیریت حافظه: stack و heap](#فصل-۷-مدیریت-حافظه-stack-و-heap)
8. [struct، union، enum و function pointer](#فصل-۸-struct-union-enum-و-function-pointer)
9. [کار با فایل و I/O](#فصل-۹-کار-با-فایل-و-io)
10. [پیش‌پردازنده](#فصل-۱۰-پیش-پردازنده)
11. [برنامه‌نویسی سیستمی: fork، signal و POSIX](#فصل-۱۱-برنامه-نویسی-سیستمی-fork-signal-و-posix)
12. [الگوها و Best Practices](#فصل-۱۲-الگوها-و-best-practices)

---

# فصل ۱: معرفی C و اولین برنامه

## C چیست و چرا هنوز مهم است؟

زبان C در سال ۱۹۷۲ توسط Dennis Ritchie در Bell Labs برای بازنویسی سیستم‌عامل UNIX ساخته شد. این تصمیم یکی از تأثیرگذارترین رویدادهای تاریخ نرم‌افزار بود: امروز هستهٔ لینوکس، بیشتر سیستم‌عامل‌ها، زبان‌های Python/PHP/Perl/Ruby و MySQL/PostgreSQL/SQLite و حتی کامپایلر gcc و clang خودشان، همگی به C (یا ++)C نوشته شده‌اند.

C یک زبان ** procedural و سطح‌پایین نسبت به بقیهٔ زبان‌های «سطح‌بالا»** است، بدون هیچ abstraction اجباری: garbage collector ندارد، runtime بزرگ ندارد، و تقریباً هر چیزی که می‌نویسید مستقیم به چند دستور اسمبلی ترجمه می‌شود. برای توسعه‌دهنده‌ای که از Python می‌آید، مهم‌ترین تفاوت‌ها این‌ها هستند:

- **حافظه دستی است:** هر `malloc` باید `free` شود؛ کامپایلر به شما اعتماد می‌کند و سؤال نمی‌پرسد.
- **هیچ exception نداریم:** خطا با مقدار برگشتی (`-1`) و `errno` مدیریت می‌شود.
- **آرایه مرز نمی‌شناسد:** `a[100]` روی آرایهٔ ۱۰ عنصری compile error نیست؛ undefined behavior است.
- **سرعت و پیش‌بینی‌پذیری:** هیچ GC pause، هیچ hidden allocation. برای kernel، driver، embedded و سیستم‌های real-time همین ویژگی‌ها C را بی‌رقیب کرده است.

C به قدری موفق بود که تقریباً همهٔ زبان‌های بعدی syntax آن را به ارث بردند: Java، JavaScript، Go، Rust و حتی Python بخش‌هایی از قیافهٔ خود را از C گرفته‌اند. پس «آشنایی با قیافه» تفاوت اصلی نیست؛ تفاوت اصلی **مدل حافظه** است.

## تاریخچهٔ فشرده

| سال | رویداد |
|---|---|
| ۱۹۷۲ | ساخت C در Bell Labs توسط Dennis Ritchie |
| ۱۹۷۳ | بازنویسی UNIX با C (اولین OS غیراسمبلی) |
| ۱۹۷۸ | کتاب K&R («The C Programming Language») — C کلاسیک |
| ۱۹۸۹ | ANSI C (C89/C90) — اولین استاندارد رسمی |
| ۱۹۹۹ | **C99** — `//`، `long long`، VLA، `<stdint.h>` (پایهٔ کاربردی امروز) |
| ۲۰۱۱ | C11 — `_Atomic`، threads، `_Static_assert` |
| ۲۰۱۷/۲۰۲۳ | C17/C23 — رفع نقص و افزودنfeatures مدرن (u8""، typeof، …) |

در این آموزش C99/C11 مبنای کار است چون پشتیبانی کامپایلرها کامل است.

## نصب کامپایلر در لینوکس

gcc استانداردِ دفاکتو است؛ clang جایگزین سازگاری است (پیام‌های خطای بهتری دارد):

```bash
sudo apt update && sudo apt install -y build-essential clang
gcc --version      # GNU Compiler Collection
clang --version    # LLVM frontend
```

**همیشه با این فلگ‌ها کامپایل کنید:**

```bash
gcc -Wall -Wextra -g -O2 source.c -o prog
```

| فلگ | کارش |
|---|---|
| `-Wall -Wextra` | فعال‌کردن warning های مهم — در C معادل «type-check سخت‌گیرانه» |
| `-g` | اطلاعات debug برای gdb/valgrind |
| `-O2` | بهینه‌سازی (برای build نهایی) |
| `-std=c11` | قفل‌کردن نسخهٔ استاندارد (اگر مهم است) |
| `-fsanitize=address` | AddressSanitizer — شکار باگ حافظه در تست (فوق‌العاده مفید) |

## Hello World با تحلیل کامل

```c
#include <stdio.h>   /* printf lives in stdio.h — declares it, does not define it */

int main(void)       /* main returns int; (void) means "takes no parameters" */
{
    printf("Hello, C!\n");
    return 0;        /* exit status: 0 = success (visible via echo $?) */
}
```

خط‌به‌خط — چون هر خط اینجا یک مفهوم است:

- `#include <stdio.h>` — دستور پیش‌پردازنده، نه کد C. فایل هدر را **متن‌وار** جای‌گذاری می‌کند. `<>` برای هدرهای سیستم (مسیر `/usr/include`) و `""` برای هدرهای پروژهٔ خودتان.
- `int main(void)` — نقطهٔ ورود. C به runtime خودش وابسته نیست؛ اجرا از `main` شروع می‌شود و مقدار برگشتی exit status سیستم‌عامل است.
- `printf("Hello, C!\n");` — فراخوانی تابع کتابخانهٔ استاندارد. `\n` لازم است چون stdout در حالت خطی با `\n` فلش می‌شود.
- `return 0;` — موفقیت. مقادیر غیرصفر به‌معنای خطا (قراردادی که در فصل ۱۲ مفصل می‌بینیم).

**تفاوت با Python:** `print` تابع builtin نیست؛ printf یک تابع کتابخانه‌ای معمولی است و C بدون `#include` اصلاً نمی‌داند وجود دارد. کامپایلر C99 برای فراخوانی تابع declare نشده خطا می‌گیرد (در C89 فقط warning بود).

**چرخهٔ کامپایل — چیزی که در Python هرگز نمی‌بینید:**

```
source.c → [پیش‌پردازنده] → source.i → [کامپایلر] → source.s (اسمبلی)
        → [assembler] → source.o (object file, باینری)
        → [linker] ← + libc.so → prog (فایل اجرایی ELF)
```

می‌توانید مراحل را ببینید: `gcc -E hello.c`، `gcc -S hello.c`، `gcc -c hello.c`، و `nm hello.o` برای دیدن symbol ها. این تقسیم‌بندی وقتی به پروژه‌های چندفایلی و Makefile می‌رسیم حیاتی می‌شود.

**تمرین فصل ۱:** فایل‌های `examples/ch01_hello.c` و `examples/ch01_compile_pipeline.c` را کامپایل و اجرا کنید و خروجی مراحل `-E`/`-S`/`-c` را ببینید.

---

# فصل ۲: متغیرها، انواع داده و عملگرها

## C از نظر یک Python/Java developer

C **statically typed** و **strongly typed در سطح بیت‌هاست**، اما نکتهٔ کلیدی این است که type در C فقط یک «اندازه و تفسیر بیت» است، نه یک شیء با متادیتا. `int` یک کلاس نیست؛ فقط ۴ بایت حافظه است که CPU آن را عدد صحیح امضادار تفسیر می‌کند. همین سادگی است که C را سریع و سخت می‌کند.

انواع بنیادی و اندازه‌های معمول (x86-64 Linux):

| نوع | اندازهٔ معمول | محدوده | یادداشت |
|---|---|---|---|
| `char` | ۱ بایت | −128..127 (یا 0..255) | فقط عدد است؛ `signed char` بودنش implementation-defined نیست، فقط «char» است |
| `short` | ۲ بایت | ±۳۲,۷۶۷ | کم‌مصرف برای فرمت‌های باینری |
| `int` | ۴ بایت | ±۲.۱ میلیارد | واحد پیش‌فرض |
| `long` | ۸ بایت (LP64) | ±۹.۲×۱۰¹⁸ | روی ویندوز ۴ بایت! به `long long` (۸ بایت تضمینی) اعتماد کنید |
| `float` | ۴ بایت | ~۷ رقم دقیق | IEEE 754 single |
| `double` | ۸ بایت | ~۱۵ رقم دقیق | پیش‌فرض literal های اعشاری |
| `size_t` | ۸ بایت | 0..۱۸ اگزابایت | نتیجهٔ `sizeof`؛ برای اندازه/ایندکس حافظه **همیشه همین** |
| `ssize_t` | ۸ بایت | امضادار | برگشتی syscall های خواندن/نوشتن |
| `int32_t`, `uint8_t`, … | از `<stdint.h>` | دقیق و قابل‌حمل | در کد حرفه‌ای برای فرمت‌های باینری الزامی |

قواعد طلایی:

1. **«معمول» یعنی معمول، نه تضمینی.** فقط `char` ≤ `short` ≤ `int` ≤ `long` تضمین شده است. `sizeof(T)` تنها مرجع حقیقت است.
2. برای اندازهٔ حافظه و ایندکس آرایه از `size_t` استفاده کنید، نه `int` — و مراقب باشید حلقهٔ معکوس `for (size_t i = n-1; i >= 0; ...)` چون `size_t` امضادار نیست، **هرگز تمام نمی‌شود**! (باگ کلاسیک)
3. `char` «کاراکتر» نیست؛ یک بایت است. برای متن واقعی UTF-8، آرایه‌ای از بایت‌ها با decoding دستی است (پروژه‌های فارسی‌زبان حتماً این را بدانند!)

## Undefined Behavior — مفهومی که در هیچ زبان دیگری این‌قدر جدی نیست

وقتی استاندارد C رفتاری را «undefined» اعلام می‌کند، یعنی به کامپایلر **اجازهٔ هر کاری** می‌دهد — از تولید نتیجهٔ غلط تا crash، تا حذف کل بخش‌های کد. مثال‌های پرتکرار UB:

- خواندن/نوشتن بیرون از محدودهٔ آرایه
- dereference کردن NULL یا pointer dangling
- استفاده از متغیر uninitialized (خواندنش، نه ساختنش)
- signed overflow: `INT_MAX + 1` در C UB است (در زبان‌های دیگر wrap می‌شود!)
- نقض strict aliasing: خواندن بایت‌های یک `float` از طریق `int*`
- `i++ + ++i` — ویرایش چندبارهٔ یک متغیر در یک sequence point

مثال معروفی که `-O2` را «کج‌خلق» نشان می‌دهد:

```c
int check(int *p) {
    int x = *p;       /* if p is NULL, this line is UB... */
    if (p == NULL)    /* ...so the compiler may delete this check entirely! */
        return -1;
    return x;
}
```

کامپایلر حق دارد شرط را حذف کند چون «اگر p تهی بود، خط قبل UB داشته و همهٔ bet ها باطل است». درس عملی: UB را نه با «تست روی ماشین خودم جواب داد» بلکه با `gcc -Wall -Wextra -fsanitize=undefined` و `-fanalyzer` شکار کنید.

## sizeof

`sizeof` **عملگر** است نه تابع، و در compile-time (به‌جز VLA) محاسبه می‌شود:

```c
printf("sizeof(int)=%zu, sizeof(double)=%zu\n", sizeof(int), sizeof(double));
int a[10];
printf("array bytes=%zu, elements=%zu\n", sizeof a, sizeof a / sizeof a[0]);
```

 `%zu` فرمت مخصوص `size_t` است. ترفند `sizeof a / sizeof a[0]` تعداد عناصر آرایهٔ واقعی (نه pointer) را می‌دهد — فقط وقتی `a` خودِ آرایه باشد؛ بعد از پاس‌دادن به تابع، به pointer تبدیل (decay) شده و این ترفند **باگ** می‌شود (فصل ۶).

## عملگرها — همان‌ها، با چند غافلگیر

| دسته | عملگرها | نکتهٔ C |
|---|---|---|
| حسابی | `+ - * / %` | تقسیم int/int همیشه **truncate** می‌شود: `7/2==3` |
| افزایشی | `++ --` | prefix vs postfix مثل Java |
| مقایسه | `== != < >` | خروجی `int` است (۰ یا ۱)، نه bool |
| منطقی | `&& \|\| !` | **short-circuit** — تضمین‌شده در استاندارد |
| بیتی | `& \| ^ ~ << >>` | کار با mask و flag؛ `>>` روی امضادار implementation-defined |
| assignment | `= += &= …` | عبارت است (مقدار دارد): `a = b = c` |
| خاص | `sizeof`، `?:`، `,` | کاما عملگر جدا از کامای آرگومان است — از آن استفاده نکنید مگر در `for` |

C99 نوع `_Bool` و هدر `<stdbool.h>` (با `bool`/`true`/`false`) را دارد؛ از آن استفاده کنید — `if (flag)` خواناتر از `if (flag != 0)` است.

## تبدیل نوع: implicit vs explicit و integer promotion

این بخش، منشأ باگ‌های خاموش C است. قواعد promotion (به‌صورت ساده‌شده):

1. `char` و `short` در هر عبارت حسابی به `int` ارتقا می‌یابند (**integer promotion**).
2. اگر نوع‌ها هنوز فرق داشته باشند، کوچک‌تر به «رتبهٔ بالاتر» تبدیل می‌شود: `int → long → long long → float → double`.
3. در `unsigned`/`signed` هم‌رتبه یا نزدیک، امضادار به unsigned تبدیل می‌شود — **حتی اگر مقدار منفی باشد!** `−1 < 1u` نتیجه‌اش **false** است چون `−1` به `4294967295` تبدیل می‌شود. این باگ در `sizeof` مقایسه‌ای خود را نشان می‌دهد:

```c
int n = -1;
if (n < (int)sizeof(buf))   /* بدون cast، همیشه false! */
```

تبدیل صریح (cast) با `(type)expr` انجام می‌شود و سه کاربرد مشروع دارد: truncate عمدی (`(int)x` روی double)، پاس‌دادن `void*` (فصل ۶)، و آرitmتیک unsigned عمدی. از cast برای «خاموش‌کردن warning» استفاده نکنید — آن warning معمولاً حق دارد.

**تمرین فصل ۲:** `examples/ch02_types.c` (sizeof و مقادیر مرزی) و `examples/ch02_cast_promotion.c` (تله‌های تبدیل نوع) را اجرا و خروجی‌ها را قبل از دیدن، حدس بزنید.

---

# فصل ۳: کنترل جریان

## همهٔ ابزارها — بدون شیر جادویی

اگر از Python می‌آید، `if/else`، `while`، `for` و `switch` (معادل match در Python 3.10) آشنا هستند. تفاوت‌های مهم:

- **بلوک scope دارد اما متغیر declaration در C99+ آزاد است** — می‌توانید `for (int i = 0; …)` بنویسید (پیش‌ترگ؟ این C89 بود که اجازه نمی‌داد).
- `switch` روی **عدد صحیح** (یا enum) کار می‌کند، نه رشته؛ و — منشأ باگ کلاسیک — **به‌طور پیش‌فرض fall-through دارد**:

```c
switch (op) {
    case 1:  do_a(); break;   /* بدون break، اجرا به case بعدی می‌ریزد! */
    case 2:  do_b(); break;
    default: do_default();
}
```

در کد مدرن، fall-through عمدی را با کامنت `/* fall through */` یا `[[fallthrough]]` (C23) مشخص کنید.

- `do { … } while (cond);` یک بار قطعاً اجرا می‌شود — الگوی idiom برای «parse-until-fail» و cleanup.
- `break` فقط از innermost حلقه/switch خارج می‌شود؛ برای خروج از حلقهٔ تو در تو، flag یا تابع جدا یا (دلیل مشروع) `goto` استفاده کنید.

## goto — وقتی در C مشروع است

در زبان‌های سطح‌بالا «goto ممنوع» یک قاعدهٔ سبک است. در C یک استثنای عملی و معروف وجود دارد: **پاک‌سازی در مسیر خطای توابع با چند منبع**:

```c
int do_work(const char *path) {
    FILE *f = fopen(path, "r");
    if (!f) return -1;
    char *buf = malloc(1024);
    if (!buf) goto close_f;            /* single cleanup path — C idiom */
    if (fread(buf, 1, 1024, f) == 0) goto free_buf;
    /* ... work ... */
    free(buf);
    fclose(f);
    return 0;
free_buf:
    free(buf);
close_f:
    fclose(f);
    return -1;
}
```

رویکرد «goto forward to cleanup label» در هستهٔ لینوکس هزاران بار استفاده شده است و از if-های تو در توی تکراری (`if (ok) { if (ok) { … } }`) تمیزتر و کم‌خطاتر است. **goto به عقب** (پرش به بالای تابع) همان بحق infamous الگوی اسپاگتی است — هرگز.

| ابزار | استفادهٔ خوب | استفادهٔ بد |
|---|---|---|
| `goto` | پرش به cleanup در تابع | جایگزین حلقه/شرط، پرش به عقب |
| `break`/`continue` | خروج/ادامهٔ حلقهٔ فعلی | منطق پیچیدهٔ چندعمقی |
| `switch` | dispatch روی enum/عدد | شرط‌های بازه‌ای |

**تمرین فصل ۳:** `examples/ch03_control.c` و `examples/ch03_switch_goto.c` — دومی الگوی goto-cleanup را عملاً نشان می‌دهد.

---

# فصل ۴: توابع و ساختار پروژه

## تابع در C: یک قالب دقیق

```c
/* prototype (declaration): signature only — lets the compiler check calls */
int average(const int *values, size_t n);

/* definition: the actual body */
int average(const int *values, size_t n)
{
    int sum = 0;
    for (size_t i = 0; i < n; i++)
        sum += values[i];
    return n ? sum / (int)n : 0;
}
```

سه مفهوم کلیدی:

1. **prototype** امضای تابع را به کامپایلر معرفی می‌کند تا فراخوانی‌ها را type-check کند. زنجیرهٔ شامل تعریف تا قبل از استفاده لازم است؛ در پروژه‌های واقعی prototype ها در `.h` می‌روند.
2. **Pass-by-value، همیشه.** در C *همه‌چیز* با مقدار کپی می‌شود — عدد، struct، و حتی خودِ pointer (آدرس کپی می‌شود). «pass-by-reference» در C وجود ندارد؛ با پاس‌دادن آدرس (pointer) **شبیه‌سازی** می‌شود.
3. `const` روی پارامتر pointer قرارداد «فقط‌خواندن» است و هم برای خوانایی و هم بهینه‌سازی کامپایلر. `const T *p` یعنی «داده ثابت»، `T *const p` یعنی «خود pointer ثابت».

## recursion

C هیچ بهینه‌سازی tail-call تضمینی ندارد (gcc معمولاً می‌کند، ولی استاندارد خواسته نشده)، پس recursion عمیق روی stack محدود (پیش‌فرض لینوکس ~۸MB) می‌تواند **stack overflow** بدهد:

```c
unsigned long long fib(unsigned n) {
    return n < 2 ? n : fib(n - 1) + fib(n - 2);  /* exponential — for teaching only */
}
```

## static و inline

- `static` روی تابع = linkage داخلی: فقط در همان translation unit دیده می‌شود. ابزار اصلی **کپسوله‌سازی در C** (private function).
- `static` روی متغیر محلی = طول عمر کل برنامه، مقدار بین فراخوانی‌ها حفظ می‌شود (معادل stateFUL closure پایه).
- `inline` (C99) **هیچ تضمینی برای درج ندارد** — فقط hint است؛ کامپایلر با `-O2` خودش تصمیم می‌گیرد. تابع `static inline` در هدر، الگوی استاندارد برای توابع کوچک است.

## جداسازی .h/.c — اولین گام معماری نرم‌افزار

قرارداد حرفه‌ای:

```
math_utils.h  →  public API (prototype ها، doc comment)
math_utils.c  →  implementation (static helpers + definitions)
main.c        →  #include "math_utils.h" و استفاده
```

```
gcc -Wall -Wextra -c math_utils.c -o math_utils.o
gcc -Wall -Wextra -c main.c -o main.o
gcc main.o math_utils.o -o app        ← linking
```

این دقیقاً کاری است که Makefile برایتان خودکار می‌کند (فصل ۱۲). سه قاعدهٔ طلایی:

1. در `.h` فقط declaration بگذارید؛ تعریف (بدنهٔ تابع، متغیر global) در `.c`.
2. هر `.h` باید **include guard** داشته باشد (فصل ۱۰).
3. هدر با `""`، هدر سیستم با `<>` — این مرز پروژه/سیستم را روشن نگه می‌دارد.

**تمرین فصل ۴:** `examples/ch04_functions.c` (static/recursion/pass-by-value) و `examples/ch04_headers_demo.c` (که در یک فایل، الگوی هدر را با include guard شبیه‌سازی می‌کند).

---

# فصل ۵: آرایه‌ها و رشته‌ها

## آرایه: حافظهٔ پیوسته، بدون متادیتا

```c
int a[5] = {10, 20, 30};          /* 0-init بقیه: {10,20,30,0,0} */
int b[]  = {1, 2, 3, 4};           /* size inferred: 4 */
int m[2][3] = {{1,2,3},{4,5,6}};   /* row-major — پیوسته در حافظه */
```

آرایهٔ C **فرمول سادهٔ است**: `a[i]` یعنی دقیقاً `*(a + i)` یعنی «آدرس شروع + i×sizeof(element)». نه length نگه می‌دارد، نه bounds-check دارد. دو نتیجه:

- `a[100]` روی آرایهٔ ۵ عنصری کامپایل و اجرا می‌شود و حافظهٔ بی‌گانه را می‌خواند — **undefined behavior**.
- تعداد عناصر باید جدا نگه‌داری شود: `(sizeof a/sizeof a[0])` یا پارامتر `size_t n` کنار آرایه. تابعی که `int a[]` می‌گیرد، در واقع `int *a` می‌گیرد (array decay).

آرایهٔ دوبعدی واقعی (`int m[2][3]`) **خطی** در حافظه است: `m[i][j]` = `((int*)m)[i*3 + j]`. پاس‌دادنش به تابع نیاز به «عرض» دارد: `void f(int m[][3], size_t rows)` — یا همه‌چیز را با pointer و اندازه دستی مدیریت کنید (پروژهٔ ۱ همین کار را می‌کند).

## رشته: قراردادی، نه نوع داده

رشتهٔ C = آرایهٔ `char` که با بایت **NUL (`'\0'`)** تمام می‌شود. `"hello"` ۶ بایت می‌گیرد: ۵ حرف + NUL. هر تابعی که رشته می‌گیرد تا رسیدن به NUL جلو می‌رود — اگر NUL نباشد، به حافظهٔ بی‌گانه می‌رسد.

| تابع `<string.h>` | کار | تله |
|---|---|---|
| `strlen(s)` | طول بدون NUL | O(n) — در حلقه ذخیره‌اش کنید |
| `strcpy(dst, src)` | کپی | **بدون bounds-check**؛ اگر src بزرگ‌تر از بافر dst باشد → buffer overflow |
| `strncpy(dst, src, n)` | کپی محدود | اگر src طولش ≥ n شد، NUL نمی‌گذارد! |
| `strcmp(a, b)` | مقایسه | خروجی ۰ یعنی «برابر» (برعکس شهود!) |
| `strstr(h, n)` | جست‌وجوی زیررشته | — |
| `snprintf(dst, n, fmt, …)` | فرمت امن | **جانشین امن همهٔ strcpy/strcat ها** |

### buffer overflow — باگ کلاسیک امنیتی

```c
char name[8];
strcpy(name, "Alexander");   /* 10 bytes into 8 — heap/stack corruption, UB */
```

این خانواده باگ‌ها ده‌ها CVE امنیتی معروف (از Morris worm تا Heartbleed-گونه‌ها) را ساخته‌اند. قانون دفاعی:

1. برای هر بافر، «اندازه» را همیشه همراه خودش نگه دارید.
2. فقط `snprintf`، `strncat` با محاسبهٔ درست، یا `strdup`/`asprintf` (GNU) استفاده کنید.
3. با `-fsanitize=address` تست کنید — همین لحظه محل دقیق overflow را نشان می‌دهد.

**ASCII/UTF-8:** هر بایت یک «کاراکتر ASCII» است؛ متن فارسی UTF-8 چندبایتی است و `strlen` تعداد **بایت** را می‌شمارد نه حرف — در پروژهٔ ۱ (CSV) این را عملاً می‌بینید.

## برنامهٔ کامل فصل: پارسر سادهٔ خطوط CSV

قبل از پروژهٔ ۱، ببینیم این مفاهیم چطور کنار هم می‌نشینند — خواندن یک فایل CSV با `fgets`، بریدن فیلدها و شمارش:

```c
#include <stdio.h>
#include <string.h>

int main(void)
{
    FILE *f = fopen("data.csv", "r");
    if (!f) { perror("fopen"); return 1; }

    char line[512];
    size_t rows = 0, cells = 0;
    while (fgets(line, sizeof line, f)) {        /* bounded line read */
        line[strcspn(line, "\r\n")] = '\0';       /* trim trailing newline, safely */
        if (line[0] == '\0' || line[0] == '#')    /* skip empty/comment rows */
            continue;
        char *save = NULL;
        for (char *tok = strtok_r(line, ",", &save); tok; tok = strtok_r(NULL, ",", &save))
            cells++;
        rows++;
    }
    fclose(f);
    printf("rows=%zu cells=%zu\n", rows, cells);
    return 0;
}
```

سه نکته در همین ۲۰ خط: `strcspn` امن‌ترین راه حذف `\n` است؛ `strtok_r` نسخهٔ **reentrant** است (نسخهٔ `strtok` با state سراسری، در برنامه‌های چندنخی باگ‌ساز)؛ و چک خط خالی/کامنت، نمونهٔ defensive programming است که در فصل ۱۲ مفصل می‌بینیم.

**تمرین فصل ۵:** `examples/ch05_arrays.c` (آرایه و layout حافظه) و `examples/ch05_strings.c` (string.h و تله‌های strncpy/strcmp).

---

# فصل ۶: Pointer ها — قلب C

> این فصل عمداً مفصل است. هر چیزی که در C «قدرت» نامیده می‌شود، از همین‌جا می‌آید.

## & و *: آدرس وdereference

هر متغیر در حافظه lives می‌کند و آدرس دارد. `&x` آدرس `x` را می‌دهد (عملگر address-of). متغیر pointer آن آدرس را **ذخیره** می‌کند، و `*p` به چیزی که p به آن اشاره می‌کند دسترسی می‌دهد (عملگر dereference):

```c
int x = 42;
int *p = &x;        /* p holds the address of x */
printf("%d\n", *p); /* 42 — follow the pointer */
*p = 99;            /* writes through the pointer — x is now 99 */
printf("%p\n", (void*)p);  /* print the raw address */
```

خوانش مهم: `int *p` یعنی «*p از نوع int است»؛ یعنی p یک pointer به int است. نوعِ «مقصد» بخشی از نوع pointer است — `int*` و `double*` با هم ناسازگارند چون dereference باید بداند چند بایت بخواند.

**معادل در زبان‌های دیگر:** pointer در C همان «reference» نیست؛ reference در Java/Python یک handle مدیریت‌شده به object است که runtime آن را می‌فهمد. pointer یک **آدرس خام عددی** است که runtime هیچ نظارتی رویش ندارد. تفاوت‌های عملی: pointer می‌تواند حساب‌شوی (arithmetic) باشد، NULL باشد، به وسط یک object اشاره کند، یا dangling باشد — و کامپایلر ساکت می‌ماند.

## pointer arithmetic

برای `T *p`:
- `p + 1` به **عنصر بعدی** اشاره می‌کند، نه بایت بعدی — کامپایلر خودش `sizeof(T)` اضافه می‌کند.
- `p2 - p1` تعداد عناصر بین دو pointer به آرایهٔ واحد است (نه بایت).
- مقایسهٔ `<` فقط بین pointer های یک آرایه تعریف‌شده است.

```c
int a[5] = {10, 20, 30, 40, 50};
int *p = a;              /* == &a[0] — array decay */
printf("%d\n", *(p + 2)); /* 30 — same as a[2] */
printf("%td\n", (a + 4) - a);  /* 4 — element distance (ptrdiff_t) */
```

قاعدهٔ طلایی: **arithmetic فقط روی عناصرِ یک آرایه/الlocation معتبر است**. `p - 1` وقتی p به شروع آرایه اشاره می‌کند UB است؛ یک جلوتر از انتها (one-past-the-end) مجاز برای محاسبه است ولی dereference نمی‌شود (`*(a + n)` روی آرایهٔ n عنصری UB).

## NULL و اشارهٔ تهی

`NULL` (از `<stddef.h>`) آدرس ۰ است — قراردادِ «به هیچ‌جا اشاره نمی‌کنم». سه قاعده:

1. pointer بی‌مقدار **باید** مقداردهی شود: `int *p = NULL;` — چون متغیر محلی uninitialized مقدار زباله دارد و dereference آن جرم UB است که معمولاً segfault می‌شود (اگر شانس بیاورید).
2. قبل از dereference چک کنید: `if (p != NULL)`.
3. `free(NULL)` طبق استاندارد no-op امن است.

## array–pointer duality — دو روی یک سکه

- نام آرایه در اکثر عبارت‌ها به pointer به عنصر اول **decay** می‌شود: `a == &a[0]`.
- `a[i]` تعریفاً `*(a + i)` است — و بامزه اینکه `i[a]` هم همین است و کامپایل می‌شود!
- تابع نمی‌تواند «آرایه» بگیرد؛ `void f(int a[10])` در signature به `void f(int *a)` تبدیل می‌شود. اندازه را جدا بدهید.
- تفاوت مهم: `sizeof(a)` روی آرایه واقعی کل بایت‌هاست، روی pointer اندازهٔ خود pointer (۸ بایت در x86-64).
- `&a` روی آرایه نوعش `int(*)[10]` است نه `int**` — این‌ها یکی نیستند (گرچه مقدار عددی یکسان‌اند).

```c
void f(int *a, size_t n);      /* the canonical array API in C */
int  arr[10];
f(arr, 10);                     /* decay happens here */
```

## pointer به pointer و آرایهٔ pointer

`T **` به دردی می‌خورد که خودِ pointer جایی باید تغییر کند (مثل خروجی تابع «آرایهٔ ساخته‌شده») یا جدولی از رشته‌ها:

```c
const char *names[] = {"Ali", "Sara", "Omid"};   /* array of pointers */
const char **p = names;                           /* pointer to pointer */
printf("%s\n", p[1]);                             /* Sara */
```

## void* — pointer ژنریک

`void*` می‌تواند آدرس هر چیزی را نگه دارد (مثل `object` در جاوا، اما بدون runtime type info) و به هر pointer تبدیل شود؛ اما **arithmetic و dereference ندارد** — اول باید cast شود. کاربردها: `malloc` (که همیشه `void*` برمی‌گرداند)، `qsort`/`bsearch` (callback ژنریک)، و opaque interface ها.

```c
void *raw = malloc(64);
int  *iv = raw;     /* implicit conversion from void* — C (not C++!) */
```

در C برخلاف ++C، تبدیل `void*`↔`T*` implicit است؛ cast نوشتن فقط برای خوانایی یا سازگاری ++C است.

## تله‌های مرگ (هفتهٔ اول هر C programmer)

| باگ | توضیح | ابزار شکار |
|---|---|---|
| dangling pointer | free شده و هنوز استفاده می‌شود | valgrind/ASan |
| wild pointer | استفاده بدون init | `-Wmaybe-uninitialized` |
| dereference NULL | segfault (بهترین حالت!) | gdb backtrace |
| pointer به متغیر محلی برگشتی از تابع | stack frame مرده است | `-Wreturn-local-addr` |
| type-punting غلط | `int*` روی double | strict-aliasing UB |

**قانون ذهنی مفید:** همیشه از خودتان بپرسید «این pointer **مالک** حافظه است یا فقط **قرض‌دار** آن؟ و چه کسی آن را free می‌کند؟» — این پرسش، کل فصل ۱۲ (ownership) است.

**تمرین فصل ۶:** `examples/ch06_pointers.c` (تمام مفاهیم بالا) و `examples/ch06_pointer_arithmetic.c` (arithmetic، duality و void*). هر دو خروجی توضیحی چاپ می‌کنند؛ قبل از اجرا حدس بزنید.

---

# فصل ۷: مدیریت حافظه: stack و heap

## دو جهانِ حافظه

هر thread یک **stack** دارد که خودکار کار می‌کند: ورود به تابع، frame (متغیرهای محلی) بالا می‌رود؛ return، پایین می‌آید. سریع، خودکار، **کوچک** (~۸MB) و عمر داده‌ها به عمر تابع گره خورده. **heap** (یا به‌قول دقیق‌تر: حافظهٔ dynamic) منطقهٔ بزرگ و مشترک است که با `malloc` رزرو و با `free` پس می‌دهید — **دستی، خطاپذیر و بی‌پایان منبع باگ**.

| ویژگی | stack | heap |
|---|---|---|
| تخصیص | خودکار با call/return | `malloc`/`free` دستی |
| سرعت | چند دستور اسمبلی | dictionary-ish (ns) — ولی این‌روزها سریع |
| اندازه | ~۸MB per thread | رم تا سقف addressing |
| عمر | تا پایان تابع | تا `free`/پایان process |
| خطای رایج | stack overflow (recursion عمیق) | leak، dangling، double-free |

## malloc / calloc / realloc / free

```c
#include <stdlib.h>

int *v = malloc(n * sizeof *v);      /* uninitialized bytes, n*sizeof(T) */
int *z = calloc(n, sizeof *v);        /* zeroed — AND overflow-checked */
v = realloc(v, new_n * sizeof *v);    /* may MOVE the block! */
free(v);                              /* returns it to the allocator */
```

قواعد حیاتی:

1. **`malloc` را چک کنید.** برگشتی NULL یعنی رم تمام (در لینوکس با overcommit معمولاً زود نمی‌شود، ولی «معمولاً» مهندسی نیست).
2. **`realloc` ممکن است بلوک را جابه‌جا کند.** الگوی درست: `int *tmp = realloc(v, …); if (tmp) v = tmp;` — چون اگر مستقیم `v = realloc(v, …)` بنویسید و شکست بخورد، v را (تنها handle به حافظه) از دست می‌دهید و leak قطعی است.
3. `sizeof *v` به‌جای `sizeof(int)` — در برابر تغییر نوع v مقاوم است.
4. هر `malloc` دقیقاً یک `free`؛ نه صفر (leak)، نه دو (double-free → UB و معمولاً کرش allocator).

## سه باگ کلاسیک

**Memory leak** — فراموش‌کردن free. پردازه بزرگ‌تر می‌شود؛ در سرویس بلندمدت، مرگ خاموش:

```c
char *p = malloc(1024);
/* ... no free(p) — leak */
```

**Dangling pointer (use-after-free)** — استفاده بعد از free:

```c
free(p);
printf("%s\n", p);   /* UB — p is dangling now */
```

الگوی دفاعی: بعد از هر `free(p)` بلافاصله `p = NULL;` — dereference بعدی حداقل segfaultِ بلافصل و قابل دیباگ می‌شود، نه خرابی خاموش.

**Buffer overflow** — نوشتن بیرون از محدوده (فصل ۵) که در heap ساختارهای allocator را خراب می‌کند.

## valgrind — بهترین دوست شما

```bash
gcc -Wall -Wextra -g leaky.c -o leaky
valgrind --leak-check=full --show-leak-kinds=all ./leaky
```

valgrind برنامه را در ماشین مجازی instrument شده اجرا می‌کند و هر خواندن/نوشتن uninitialized، هر free نامعتبر و هر بایتِ glibc نگه‌داشته‌شدهٔ نهایی را با شمارهٔ خط گزارش می‌کند. جایگزین سریع‌تر: `-fsanitize=address,undefined` (ASan/UBSan) که مستقیم در باینری instrument می‌کند — برای تست روزمره حتی سریع‌تر و دقیق‌تر است. **قاعده:** هیچ کدی بدون یکی از این دو «قابل تحویل» نیست.

## alignment

CPU ترجیح می‌دهد متغیرهای چندبایتی در آدرس‌های مضرب «اندازهٔ طبیعی» باشند (x86 اجباری‌اش نمی‌کند ولی کند می‌شود؛ ARM گاهی exception می‌دهد). `malloc` همیشه حافظه‌ای می‌دهد که برای هر نوع بنیادی aligned است (معمولاً ۱۶ بایت در x86-64). توابع کمکی: `alignof(T)`، `_Alignas(n)` (C11) و برای allocator دستی: `aligned_alloc`/`posix_memalign`. در پروژهٔ ۲ (mymalloc) سرِ alignment حسابی می‌کنیم چون header بلوک باید بتواند هر payload را aligned نگه دارد.

**q&a:** برای این که این مطلب را عملاً ببینید، مثال ch07_heap.c را یک‌بار با `valgrind --leak-check=full` و یک‌بار با `-fsanitize=address` اجرا و خروجی هر دو را مقایسه کنید.

**تمرین فصل ۷:** `examples/ch07_heap.c` را با و بدون valgrind/ASan اجرا کنید — این فایل عمداً یک نمونهٔ «بد» و نسخهٔ «خوب» هر دو را دارد.

## بافر سطر با getline — الگوی مدرن

```c
FILE *f = fopen("big.log", "r");
if (!f) return 1;

char *line = NULL;      /* getline allocates/reallocs it for us */
size_t cap = 0;
ssize_t len;
size_t no = 0;
while ((len = getline(&line, &cap, f)) != -1) {
    no++;
    if (len > 0 && line[len - 1] == '\n')
        line[--len] = '\0';        /* strip newline in-place */
    /* ... process line ... */
}
free(line);                         /* single free at the end — no leak */
fclose(f);
printf("processed %zu lines\n", no);
```

`getline` حتی سطرهای طولانی‌تر از هر بافر ثابتی را مدیریت می‌کند — بهترین ابزار برای پارس فایل متنی در C مدرن؛ در پروژهٔ ۱ برای خواندن CSV از همین استفاده می‌کنیم.

---

# فصل ۸: struct، union، enum و function pointer

## struct: دادهٔ ترکیبی خودتان را بسازید

```c
struct user {
    char     name[32];
    int      age;
    double   score;
};

struct user u = {.name = "Sara", .age = 30, .score = 19.75};  /* designated init */
u.age = 31;            /* field access */
struct user *pu = &u;
pu->age = 32;          /* p->field is shorthand for (*p).field */
```

**Assignment کپی است!** `struct user b = u;` کل محتوا را بایت‌به‌بایت کپی می‌کند (برای struct بدون pointer عضو — shallow copy؛ اگر عضو pointer دارد، دو struct روی یک حافظه share می‌شوند و double-free پیش می‌آید). پاس‌دادن struct بزرگ به تابع هم کپیِ کامل است — بزرگ‌ها را با pointer بدهید: `void f(const struct user *u)`.

## memory layout و padding — «چرا struct من بزرگ‌تر از جمع فیلدهاست؟»

```c
struct s1 { char c; int i; char c2; };   /* sizeof == 12, not 6! */
struct s2 { int i; char c; char c2; };   /* sizeof == 8 */
```

کامپایلر فیلدها را به boundary طبیعی‌شان align می‌کند و «سوراخ» (padding) می‌گذارد: در s1، بعد از `c` سه بایت pad، بعد از `c2` سه بایت tail padding. **قاعدهٔ مرتب‌سازی: بزرگ به کوچک** — هم فضا ذخیره می‌کند هم cache-friendly است. ابزارها: `sizeof`، `offsetof(struct s, field)` (از `<stddef.h>`) و clang `-Xclang -fdump-record-layouts` یا پارامتر gcc `-Wpadded`. وقتی فرمت باینری روی دیسک می‌نویسید، padding را با `__attribute__((packed))` حذف یا serialization دستی انجام دهید — هرگز struct خام را fwrite نکنید مگر layout را доказ کرده باشید (فصل ۹).

## union: چند تفسیر از یک حافظه

```c
union value {
    long   as_int;
    double as_float;
    char   bytes[8];
};
```

همهٔ اعضا روی **همان بایت‌ها** live می‌کنند؛ union اندازهٔ بزرگ‌ترین عضو را دارد و در هر لحظه فقط عضوی که آخرین بار نوشته شده معتبر است. کاربردها: type-punning (با احتیاط؛ C11 `memcpy` را راه امن می‌داند)، صرفه‌جویی حافظه در parser های token-دار، و decode فرمت‌های wire.

## enum و typedef

```c
enum status { OK = 0, E_IO = 1, E_PARSE = 2 };   /* int constants — no type safety */
typedef enum status status_t;

typedef struct point { double x, y; } point_t;   /* the everyday idiom */
point_t p = {1.0, 2.0};
```

`typedef` نام مستعار نوع می‌سازد و در C صرفاً خوانایی/قابل‌حملی می‌آورد (فرق template/generic ندارد). پسوند `_t` از فضای نام POSIX است؛ در کدهای خیلی بزرگ اسم‌های پروژه‌ای مثل `point` بدون پسوند هم رایج است.

## function pointer — «reference به کد»

```c
/* type: pointer to function taking (const void*, const void*) returning int */
int  cmp_int(const void *a, const void *b);
int (*cmp)(const void *, const void *) = cmp_int;

printf("%d\n", cmp(&x, &y));   /* calling through the pointer */
```

function pointer قلب **polymorphism در C** است: `qsort(array, n, size, comparator)`، callback های event loop، جدول‌های dispatch (op table). الگوی جدول:

```c
struct command {
    const char *name;
    int (*run)(int argc, char **argv);   /* vtable, C-style */
};
static const struct command commands[] = {
    {"help",  cmd_help},
    {"echo",  cmd_echo},
};
```

با `typedef` خواناتر می‌شود: `typedef int (*cmp_fn)(const void *, const void *);`. (فرق با closure های زبان‌های مدرن: function pointer **state ندارد** — context باید جدا پاس شود، مثل پارامتر `void *userdata`.)

## opaque struct — PIMPL در C

قوی‌ترین ابزار کپسوله‌سازی C: در هدر فقط یک `typedef struct handle handle_t;` (struct ناشناس) می‌گذارید و تعریف واقعی در `.c` می‌ماند. کاربر نمی‌تواند فیلدی را بخواند یا `sizeof` بگیرد — API شما مالِ خودتان می‌ماند و می‌توانید layout را آزادانه عوض کنید بدون recompile کدهای کاربر. پروژه‌های ۱ و ۲ هر دو این الگو را به کار می‌برند (`typedef struct csv_table csv_table;`).

**تمرین فصل ۸:** `examples/ch08_structs.c` (padding/offsetof/union) و `examples/ch08_function_pointers.c` (dispatch table با qsort).

---

# فصل ۹: کار با فایل و I/O

## FILE* و مدل stream

stdio یک abstraction بافرگذاشته روی syscall های `read(2)`/`write(2)` است: بافر داخلی، خواندن بلوکی و بهینگی. الگوی پایه:

```c
FILE *f = fopen("data.txt", "r");     /* NULL on failure — ALWAYS check */
if (!f) { perror("fopen"); return 1; }

char line[256];
while (fgets(line, sizeof line, f))    /* reads a line, NUL-terminated, bounded */
    printf("read: %s", line);

fclose(f);                              /* flushes the buffer — forgetting it loses data */
```

| mode | معنی | نکته |
|---|---|---|
| `r`/`w`/`a` | خواندن/نوشتن (truncate)/append | متنی — روی لینوکس همان باینری است |
| `rb`/`wb`/`ab` | همان‌ها باینری | روی ویندوز فرق دارد (CRLF) |
| `r+`/`w+`/`a+` | خواندن+نوشتن | seek لازم دارد |

## توابع کلیدی

- **متن:** `fgets` (همیشه bounded — جانشین `gets` که از C11 حذف شد!)، `fputs`، `fprintf(f, fmt, …)`، `fscanf`.
- **باینری:** `fread(ptr, size, n, f)` و `fwrite(ptr, size, n, f)` — تعداد عناصر خوانده/نوشته‌شده را برمی‌گردانند؛ اگر کمتر از n است، یا EOF است یا خطا: با `feof`/`ferror` تفکیک کنید.
- **خط به خط مدرن:** `getline(&buf, &cap, f)` (POSIX 2008) — خودش بافر را رشد می‌دهد؛ بعد از پایان `free(buf)`. این بهترین ابزار پارس CSV/لاگ است (پروژهٔ ۱).
- **جابه‌جایی:** `fseek`/`ftell`/`rewind`؛ برای فایل‌های بزرگ `fseeko/ftello` (off_t ۶۴بیتی).
- **بافرها:** `fflush(f)` برای push، `setvbuf` برای تنظیم/غیرفعال‌سازی بافر.

## باینری vs متنی — و چرا fwrite کردن struct خطرناک است

متن قابل‌حمل و دیباگ‌پذیر است؛ باینری فشرده و سریع. اما نوشتن خام struct با fwrite سه خطر دارد: **padding** بین فیلدها (وابسته به کامپایلر)، **endianness** (x86 little vs شبکه big)، و **sizeof نوع‌های متغیر** (long روی ویندوز/لینوکس). راه درست: فیلد‌به‌فیلد serialize کنید یا یک فرمت صریح تعریف کنید (مثل what SQLite does). `fwrite` وقتی عالی است که طرفین قرارداد صریح دارند — همان کار را در پروژهٔ ۳ می‌بینیم (p نوشتن مستقیم در حافظهٔ VGA!).

## stdin/stdout/stderr و buffering

سه stream از قبل بازند. stdout در حالت non-tty (مثل pipe) **fully buffered** است و stderr **unbuffered** — برای همین لاگ خطا باید به stderr برود تا ترتیب با stdout قاطی نشود: `fprintf(stderr, "error: %s\n", msg);`.

## argv و envp

```c
int main(int argc, char *argv[])      /* argv[0] = program name, argv[argc] = NULL */
{
    for (int i = 0; i < argc; i++)
        printf("arg %d: %s\n", i, argv[i]);
}

int main(int argc, char *argv[], char *envp[])   /* third param: environment (POSIX-flavor) */
```

برای env متداول‌تر `getenv("HOME")` (خواندن) و `setenv/unsetenv` (تغییر در process خودتان) است. پارس آرگومان جدی را با `getopt_long` انجام دهید — در پروژهٔ ۱ دستی می‌نویسیم تا سازوکار را بفهمید و بعد از `getopt` استفاده کنید.

**تمرین فصل ۹:** `examples/ch09_files.c` (نوشتن/خواندن متن و باینری در `/tmp`) و `examples/ch09_argv_env.c`.

---

# فصل ۱۰: پیش‌پردازنده

## کامپایلِ قبل از کامپایل

پیش‌پردازنده یک **جست‌وجو/جای‌گذاری متن** قدرتمند است که قبل از کامپایل اجرا می‌شود (`gcc -E` خروجی‌اش را نشان می‌دهد). سه دستور اصلی: `#include`، `#define`، `#if(def)`.

## #define و macro ها — قدرت و خطر

```c
#define MAX_LEN 256                        /* object-like macro: constant */
#define SQUARE(x) ((x) * (x))              /* function-like macro: text substitution! */
```

macro **جای‌گذاری متن است، نه تابع**: قبل از کامپایل، متن آرگومان‌ها عیناً در بدنهٔ macro قرار می‌گیرند. اگر پرانتزها را نگذارید، کلاسیک‌ترین باگ‌های تاریخ C متولد می‌شوند:

```c
#define BAD_SQUARE(x) x * x
BAD_SQUARE(1 + 2)   /* expands to: 1 + 2 * 1 + 2  == 5, not 9! */
#define BAD_MAX(a,b) (a > b ? a : b)
int m = BAD_MAX(i++, j);   /* i can be incremented TWICE — side effect duplicated */
```

قواعد بقا:
1. هر استفاده از پارامتر را پرانتز بزنید؛ کل macro را هم.
2. macro پارامتردار هرگز با آرگومان side-effect دار صدا زده نشود.
3. به‌جای constant macro، در C++ سراغ `const`/`constexpr` می‌رویم — در C برای ثابت‌های integer، `enum` یا `static const` گاهی بهتر است، ولی `#define` برای شرط‌های `#if` بی‌جایگزین است.

**تلهٔ معروف:** macro های کاربردی از `<ctype.h>` — `tolower(c)` را روی `char` امضادار نزنید: اول cast به `(unsigned char)`، و هرگز آرگومان با side-effect.

## include guard — بدون آن پروژه چندفایلی نصفه‌شکسته است

```c
/* mylib.h */
#ifndef MYLIB_H
#define MYLIB_H
/* ... declarations ... */
#endif /* MYLIB_H */
```

بدون guard، include تو در تو فایل را دو بار جای‌گذاری می‌کند و «redefinition» خطا می‌دهد. جایگزین مدرن: `#pragma once` (پشتیبانی همه‌جا تقریباً هست، ولی استاندارد نیست — هر دو را در این بسته می‌بینید).

## conditional compilation

```c
#ifdef DEBUG
    #define LOG(fmt, ...) fprintf(stderr, "[debug] " fmt "\n", __VA_ARGS__)
#else
    #define LOG(fmt, ...) ((void)0)
#endif

#if defined(__linux__) && !defined(NDEBUG)
    /* linux-only debug build */
#endif
```

`__VA_ARGS__` (C99) macro واریادیک می‌سازد. کاربردهای واقعی: build debug/release، کد platform-specific، حذف کد تست از build نهایی، feature flag ها در کتابخانه‌ها.

## macro های «کاربردی» که هر پروژه‌ای دارد

```c
#define ARRAY_LEN(a)   (sizeof(a) / sizeof((a)[0]))   /* compile-time array length */
#define BIT(n)         (1u << (n))
#define MAX(a, b)      ((a) > (b) ? (a) : (b))
#define SWAP(a, b)     do { typeof(a) _t = (a); (a) = (b); (b) = _t; } while (0)
```

`do { … } while (0)` ترفند استاندارد است تا macro چندخطی مثل یک statement در `if/else` رفتار کند. `typeof` (GCC/clang، در C23 استاندارد) SWAP ژنریک می‌سازد.

**تمرین فصل ۱۰:** `examples/ch10_preprocessor.c` را یک بار با `gcc -DDEBUG=1 …` و یک بار بدون آن کامپایل کنید و تفاوت را ببینید.

---

# فصل ۱۱: برنامه‌نویسی سیستمی: fork، signal و POSIX

## سیستم‌عامل، سرویس‌دهندهٔ syscall ها

زبان C «کتابخانهٔ» استاندارد کوچکی دارد؛ قدرت واقعی‌اش از نزدیکی به syscall های سیستم‌عامل می‌آید. POSIX (استاندارد Portable Operating System Interface) قرارداد API یونیکسی است که لینوکس از آن پیروی می‌کند. هر syscall عدد است؛ libc پوشش C ی آن را می‌دهد.

## fork / exec / wait — مدل process یونیکس

برخلاف `CreateProcess` ویندوز یا thread ها، در یونیکس ایجاد process دو مرحله دارد:

```c
#include <unistd.h>   /* fork, exec*, getpid, sleep */
#include <sys/wait.h> /* waitpid */

pid_t pid = fork();               /* THE syscall: duplicate the current process */
if (pid == 0) {
    /* child: gets a copy of the address space (COW) — returns 0 */
    execlp("ls", "ls", "-l", (char *)NULL);   /* replace image; NO return on success */
    _exit(127);                   /* exec failed — 127 is the conventional code */
} else if (pid > 0) {
    /* parent: returns child's pid */
    int status = 0;
    waitpid(pid, &status, 0);     /* reap the child — or it becomes a zombie! */
    if (WIFEXITED(status))
        printf("child exited with %d\n", WEXITSTATUS(status));
}
```

- `fork` یک‌بار فراخوانی می‌شود و **دو بار برمی‌گردد** — این جمله‌ی معروف است چون دقیقاً همین است: یک process دوقلوی (تقریباً) یکسان می‌سازد؛ حافظه با copy-on-write مشترک می‌ماند.
- خانوادهٔ `exec` برنامهٔ فعلی را **جایگزین** می‌کند (پس هیچ‌وقت successful برنمی‌گردد). سطر آخر exec همیشه handler خطاست.
- فرزندِ بی‌پدر پس از خروج «zombie» می‌شود تا والد `wait` کند — در daemon ها باید `SIGCHLD` را با `SIG_IGN` یا handler ربایت کرد.

## signals — نرمِ وقفه

Signal، اعلان asynchronous از kernel یا process دیگر است:

```c
#include <signal.h>

static volatile sig_atomic_t g_stop = 0;   /* async-signal-safe flag */

static void on_sigint(int sig) {
    (void)sig;
    g_stop = 1;                            /* just set a flag — keep handlers tiny */
}

int main(void) {
    struct sigaction sa = {0};
    sa.sa_handler = on_sigint;
    sigemptyset(&sa.sa_mask);
    sigaction(SIGINT, &sa, NULL);          /* better than old signal() */

    while (!g_stop) pause();               /* sleep until a signal arrives */
    puts("clean shutdown");
}
```

قاعده: handler فقط کارهای async-signal-safe انجام دهد (set flag، write). `printf` در handler **مجاز نیست**. متغیر flag حتماً `volatile sig_atomic_t` — بدون آن کامپایلر در `-O2` حلقه را به infinite loop تبدیل می‌کند (باگ واقعی و شایع!).

| signal | معنی | پیش‌فرض |
|---|---|---|
| `SIGINT` | Ctrl+C | terminate |
| `SIGTERM` | «لطفاً برو» (kill پیش‌فرض) | terminate |
| `SIGKILL` | غیرقابل گرفتن — «برو» | terminate |
| `SIGSEGV` | دسترسی حافظهٔ نامعتبر | core dump |
| `SIGCHLD` | مرگ فرزند | ignore |
| `SIGPIPE` | نوشتن در pipe بسته | terminate (در network code معمولاً `SIG_IGN`!) |

## errno و خطای syscall

قرارداد POSIX: خطا با برگرداندن `-1` (یا NULL) + تنظیم `errno` اعلام می‌شود:

```c
#include <errno.h>   /* errno, E* codes */
#include <string.h>  /* strerror */

ssize_t n = read(fd, buf, sizeof buf);
if (n == -1) {
    fprintf(stderr, "read failed: %s (errno=%d)\n", strerror(errno), errno);
}
```

**نکتهٔ مرگبار:** `errno` فقط بعد از شکستِ تابع معتبر است — بعد از موفقیت reset نمی‌شود. مقدارش را بلافاصله ذخیره کنید. `perror("open")` میان‌بُر متداول است. کد های معروف: `ENOENT` (فایل نیست)، `EACCES` (دسترسی)، `ENOMEM`، `EINTR` (syscall با signal قطع شد — در C11 threads یک راه استاندارد برای این مشکل است).

## جدول syscall های پرکاربرد (vfs/proc/mem/net)

| syscall | کار | معادل کتابخانه‌ای |
|---|---|---|
| `open/close` | باز/بستن fd | `fopen`/`fclose` |
| `read/write` | خواندن/نوشتن خام | `fread`/`fwrite` |
| `lseek` | جابه‌جایی offset | `fseek` |
| `mmap/munmap` | نگاشت حافظه | — (پروژهٔ ۲!) |
| `brk/sbrk` | تغییر heap break | — (تاریخی، malloc قدیم) |
| `stat/fstat` | metadata فایل | `stat()` در libc |
| `unlink/rename/mkdir` | مدیریت فایل | هم syscall هم libc |
| `fork/wait/waitpid` | process | — |
| `execve` | جایگزینی image | `exec*` |
| `kill` | ارسال signal | `kill`/`raise` |
| `clone` | thread (پایهٔ NPTL) | `pthread_create` |
| `socket/bind/listen/accept` | شبکه | same names in libc |
| `pipe/dup2` | لوله/fd بازی | `popen` (بالادستی) |
| `ioctl` | «هرچیزِ دیگر» device ها | — |
| `nanosleep` | خواب | `sleep` |
| `getpid/getppid/getuid` | شناسه‌ها | same |

برای دیدن syscall های واقعیِ یک اجرا: `strace ./prog` — ساعت‌ها سرگرمیِ آموزشی دارد.

**تمرین فصل ۱۱:** `examples/ch11_fork.c`، `examples/ch11_signals.c` و `examples/ch11_errno.c` — هر سه POSIX-reallife هستند.

---

# فصل ۱۲: الگوها و Best Practices

## ownership — «مالکِ این حافظه کیست؟»

C هیچ GC و ownership-tracker ندارد؛ این مسئولیت به‌عنوان **قرارداد مستند** روی دوش شماست. هر allocation باید یک مالک مشخص (فرد یا تابعی که مسئول free است) داشته باشد و API شما این قرارداد را در اسم و doc-comment صریح کند:

```c
/* Returns a newly allocated string (caller owns, must free).
   Returns NULL on allocation failure. */
char *dup_uppercase(const char *s);
```

قواعد رایج جامعهٔ C:

- **creator owns → caller frees:** تابع allocating، خروجی را می‌دهد؛ فراخواننده `free` می‌کند (قرارداد `strdup`).
- **container owns:** library یک handle می‌دهد با `x_destroy()` برای آزادسازی کل درخت داده (الگوی `csv_table` در پروژهٔ ۱ و pool در پروژهٔ ۲).
- **borrow:** پارامتر `const char *s` یعنی «فقط قرض می‌گیرم، free نمی‌کنم، lifetime اش با فراخواننده است».
- **transfer:** گاهی برای move — در doc بنویسید «ownership transfers to callee».

هر جا قرارداد مبهم شود، leak یا double-free زاده می‌شود. یک سطر کامنت doc ارزش یک شب دیباگ دارد.

## cleanup منظم (RAII-like در C)

++C سازوکار RAII دارد؛ در C باید دستی و **structured** باشیم. الگوی goto-cleanup (فصل ۳) برای تابع و الگوی wrapper برای lifetime:

```c
/* small RAII-ish pattern: scope guard via for-loop */
#define WITH_FILE(var, path, mode)                     \
    for (FILE *var = fopen(path, mode); var; fclose(var), var = NULL) \
        for (int _once = 1; _once; _once = 0)
```

ابزار مدرن‌تر: `__attribute__((cleanup(free_ptr)))` در gcc/clang — متغیر را در خروج scope خودکار به تابع cleanup می‌دهد. برای کد جدی و portable، goto-cleanup هنوز پادشاه است.

## error handling idioms

1. **exit status قراردادی:** موفقیت ۰، شکست −۱ (یا NULL/غیرصفر)، و `errno` دلیل. با `_Generic`/enum مشخّص‌تر هم می‌شود ولی errno مبنای ecosystem است.
2. **هر فراخوانی چک شود.** «فعلاً چک نمی‌کنم» در C یعنی «فعلاً باخته‌ام». helper بنویسید: `die()`, `xmalloc()`:
   ```c
   static void *xmalloc(size_t n) {
       void *p = malloc(n);
       if (!p) { perror("malloc"); exit(1); }
       return p;
   }
   ```
3. خطا **فوراً گزارش و propagate** شود؛ گزارش دیرهنگام، ریشهٔ debug های چندروزه است.
4. در library: هرگز `exit` نکنید — برگردانید تا caller تصمیم بگیرد (فرق library و tool).

## defensive programming

- همه ورودی‌های مرزی (argc، NULL، طول صفر، fd بسته) را در ابتدای تابع چک کنید و fail fast.
- برای state داخلی، `assert(cond)` — فقط در debug build فعال (`-DNDEBUG` حذفش می‌کند). assert برای «باگ برنامه‌نویس» است نه «خطای کاربر».
- بافرها را فقط با طول همراه بسازید؛ تابع‌های unbounded (strcpy، sprintf، gets) را از codebase حذف کنید (grep کنید!).
- `-fsanitize=address,undefined` را بخشی از CI کنید و valgrind را در تست شبانه.
- هر `free(p)` را با `p = NULL` دنبال کنید.

## ساخت پروژه: Makefile

```make
CC      = gcc
CFLAGS  = -Wall -Wextra -g -O2 -std=c11
BIN     = app
SRCS    = main.c util.c db.c
OBJS    = $(SRCS:.c=.o)

$(BIN): $(OBJS)
        $(CC) $(CFLAGS) -o $@ $^

%.o: %.c
        $(CC) $(CFLAGS) -c $< -o $@

main.o util.o: util.h
clean:
        rm -f $(OBJS) $(BIN)
.PHONY: clean
```

- make dependency graph می‌سازد: فقط فایل‌های تغییرکرده rebuild می‌شوند.
- target `clean` + `.PHONY` الزامی است؛ متغیرها از خط فرمان قابل override اند (`make CFLAGS=-O0`).
- برای پروژه‌های بزرگ‌تر: recursive make لازم نیست — single top Makefile بهتر است.

## سبک و ساختار کد

- یک واحد ترجمه (translation unit) = یک «ماژول»: `foo.h` (API) + `foo.c` (پیاده). همهٔ چیزهای غیرعمومی در foo.c باید `static` باشند.
- نام‌گذاری: یک قرارداد انتخاب و ثابت بمانید (snake_case در ecosystem یونیکس رایج است).
- header باید self-contained باشد: خودش همه include های لازمش را داشته باشد.
- `const` wherever applicable؛ `(void)unused_param;` برای silence کردن warning در interface های ثابت.

## C در برابر Go / Rust / Java — جای درست هر ابزار

| ویژگی | C | Go | Rust | Java |
|---|---|---|---|---|
| سال | ۱۹۷۲ | ۲۰۰۹ | ۲۰۱۵ | ۱۹۹۵ |
| مدیریت حافظه | دستی (malloc/free) | GC | ownership + borrow checker | GC |
| سرعت اجرا | بی‌رقیب، predictable | سریع (GC pause دارد) | هم‌تراز C | JVM JIT سریع، warmup دارد |
| اندازهٔ runtime | ~۰ (freestanding) | چند MB | ~۰ | JVM ~ده‌ها MB |
| type safety | ضعیف (cast آزاد، UB) | متوسط | قوی‌ترین | قوی |
| concurrency | pthread/atomic | goroutine/channel | thread + Send/Sync | thread/virtual |
| مناسب برای | kernel، driver، embedded، legacy، libc | سرویس شبکه/CLI، concurrency زیاد | systems با safety، new code | enterprise، Android، big scale |
| ابزار خطای حافظه | valgrind/ASan (پس‌گوی) | نیازی نیست | compile-time (پیش‌گوی) | نیازی نیست |
| زمانِ یادگیریِ «ایمن» | طولانی (سال‌ها تله) | کوتاه | متوسط-طولانی (نبرد borrow checker) |

**جمع‌بندی:** C را نه چون «مدرن» است، بلکه چون **زیرِ همه‌چیز** است یاد می‌گیریم: کسی که C را فهمیده، fork، mmap، vtable، cache line و ABI را لمس کرده و هر زبان دیگری را در سطح عمیق‌تری می‌فهمد.

## نقشهٔ ادامهٔ راه

- **پروژهٔ ۱ (csvquery):** همهٔ فصل‌های ۴–۹ در یک ابزار واقعی CLI.
- **پروژهٔ ۲ (mymalloc):** فصل‌های ۶ و ۷ به‌صورت «از آن‌طرف میز» — خودتان allocator باشید.
- **پروژهٔ ۳ (minios):** فصل‌های ۱۰ و ۱۱ به سطح سخت‌افزار: bootloader، IDT، keyboard.

سوالی بود، ابزارها را باز کنید: `man 3 malloc`، `man 2 fork`، `gcc --help=common`، و کتاب‌های K&R و «Modern C» (Jens Gustedt) و «The Linux Programming Interface» (Kerrisk).

---

# پیوست: پرسش‌های متداول یک تازه‌واردِ C

**۱. «چرا `sizeof(array)` داخل تابع اشتباه است؟»**
چون آرایه هنگام پاس‌دادن به pointer decay می‌کند؛ داخل تابع فقط pointer ۸ بایتی دارید. اندازه را پارامتر جدا کنید: `void f(int *a, size_t n)`.

**۲. «چرا `char *s = "hi"; s[0] = 'H';` کرش می‌کند؟»**
String literal ها در بخش فقط-خواندنیِ data segment (`.rodata`) قرار می‌گیرند. نوشتن در آن‌ها UB است. همیشه `const char *` برای literal بنویسید و برای قابل‌ویرایش، آرایه: `char s[] = "hi";`.

**۳. «فرق `char *s` و `char s[]` چیست؟»**
`s` اول یک pointer ۸ بایتی است که به literal اشاره می‌کند؛ دومی آرایه‌ای است که **محتوایش** از literal کپی شده. `sizeof` فرقشان را لو می‌دهد.

**۴. «`malloc(0)` چی برمی‌گرداند؟»**
طبق استاندارد: یا NULL یا pointer یکتای free-able. به هر حال `free` اش مجاز است. در عمل هیچ‌وقت با size صفر malloc نکنید.

**۵. «آیا `free` واقعاً حافظه را به سیستم‌عامل پس می‌دهد؟»**
معمولاً نه! glibc بلوک‌های آزاد را در خود نگه می‌دارد تا تخصیص بعدی سریع باشد؛ فقط chunk های بزرگ (mmap-ed) به کرنل پس داده می‌شوند. برای همین «RSS کم نمی‌شود» پس از free — این باگ نیست، طراحی است.

**۶. «چرا header هایم دوبار include می‌شوند و خطا می‌دهد؟»**
include guard یادتان رفته: `#ifndef X_H / #define X_H / ... / #endif`.

**۷. «`int main()` یا `int main(void)`؟»**
`void` — چون `()` در C یعنی «پارامترهای نامشخص» (K&R style). با `void` کامپایلر فراخوانی `main(1,2,3)` را نمی‌پذیرد.

**۸. «چطور بدون GC از leak ایمن باشم؟»**
ownership را مستند کنید (فصل ۱۲)، هر تابع یک مسیر cleanup داشته باشد (goto idiom)، و CI را با ASan/valgrind مسلح کنید.

**۹. «`static` روی متغیر global با تابع چه فرقی دارد؟»**
هیچ — هر دو linkage داخلی می‌سازند (نام فقط در همان `.c` دیده می‌شود). `static` روی متغیر محلی چیز دیگری است: storage duration طولانی با visibility محلی.

**۱۰. «کدام نسخهٔ C را یاد بگیرم؟»**
C11 را بنویسید، C99 را بدانید (پایهٔ کدهای موجود)، C23 را دنبال کنید. C89 فقط برای legacy/embedded های کهنه است.
