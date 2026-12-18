# 🔵 آموزش کامل زبان C — از صفر تا معماری سیستم‌ها

> این بسته، زبان C را **به ترتیب و از پایه** آموزش می‌دهد؛ بعد در فصل‌های پایانی، الگوهای فایل زمینه (Router، Middleware، Container، Event و...) را با C خالص پیاده می‌کند و در پایان، پروژه‌ی کامل **مینی‌فریم‌ورک `minifw`** را می‌سازیم که سیستم‌های مرحله ۱ تا ۴ نقشه راه (Core, Data-like, Auth, CMS) را پیاده‌سازی کرده است.

**قبل از شروع این فایل را تا آخر بخوانید، بعد مثال‌ها را به ترتیب اجرا کنید:**

```bash
source /home/z/my-project/toolchain/env.sh    # فعال‌سازی gcc 14 (اگر لازم شد)
cd /home/z/my-project/download/polyglot-294-systems/10-c

gcc -Wall -Wextra -o /tmp/ex_01 examples/01_hello.c && /tmp/ex_01
gcc -Wall -Wextra -o /tmp/ex_02 examples/02_variables.c && /tmp/ex_02
# ... تا آخر (فایل‌ها: examples/01_hello.c تا examples/22_event_listener.c)
```

**پروژه‌ی پایانی:** `project/README.md` را بخوانید و با `make -C project run` (یا مستقیم `make && ./minifw`) اجرا کنید.

---

## فهرست فصل‌ها

| فصل | موضوع | مثال‌ها |
|-----|--------|---------|
| ۱ | شروع کار: کامپایلر gcc و اولین برنامه | `01` |
| ۲ | متغیرها، انواع داده و sizeof | `02` |
| ۳ | عملگرها و اولویت آن‌ها | `03` |
| ۴ | کنترل جریان: شرط و switch | `04` |
| ۵ | حلقه‌ها | `05` |
| ۶ | آرایه‌ها (یک‌بعدی و دوبعدی) | `06` |
| ۷ | رشته‌ها و string.h | `07` |
| ۸ | توابع و prototype | `08` |
| ۹ | اشاره‌گرها (Pointers) — قلب C | `09` |
| ۱۰ | اشاره‌گر و آرایه | `10` |
| ۱۱ | حافظه‌ی داینامیک: malloc/free/realloc | `11` |
| ۱۲ | struct و typedef | `12` |
| ۱۳ | struct و اشاره‌گر: شی‌گرایی دستی | `13` |
| ۱۴ | union و enum | `14` |
| ۱۵ | Function Pointer و callback | `15` |
| ۱۶ | کار با فایل (FILE*) | `16` |
| ۱۷ | پیش‌پردازنده، macro و header file | `17` |
| ۱۸ | تعداد آرگومان متغیر (varargs) | `18` |
| ۱۹-۲۲ | الگوهای فایل زمینه در C: Router، Container، Middleware، Event | `19` تا `22` |
| ۲۳ | پروژه‌ی پایانی: مینی‌فریم‌ورک `minifw` | `project/` |

---

## فصل ۱ — شروع کار

C قدیمی‌ترین زبانِ زنده‌ی سیستم‌هاست (متولد ۱۹۷۲). برخلاف زبان‌های تفسیری، C **کامپایل می‌شود**: کامپایلر (gcc) کد را مستقیم به زبان ماشین تبدیل می‌کند.

```c
#include <stdio.h>                 // هدر ورودی/خروجی استاندارد

int main(void) {                   // نقطه‌ی شروع برنامه
    printf("سلام دنیا!\n");        // چاپ
    return 0;                      // ۰ = خروج موفق
}
```

- تابع `main` همان جایی است که اجرا شروع می‌شود و `return 0` یعنی «برنامه موفق بود».
- `printf` با «جای‌گذار» (placeholder) کار می‌کند: `%d` عدد صحیح، `%s` رشته، `%f` اعشار، `%c` کاراکتر، `%p` آدرس.
- `fprintf(stderr, ...)` برای چاپ روی خروجیِ خطا استفاده می‌شود.

📁 مثال: `examples/01_hello.c`

## فصل ۲ — متغیرها، انواع داده و sizeof

C **به‌شدت تایپ‌دار و ایستا** است: نوع هر متغیر هنگام کامپایل معلوم است و تغییر نمی‌کند.

```c
int    age   = 25;        // صحیح (۴ بایت)
float  price = 19.99f;    // اعشار تک‌دقت
double pi    = 3.14159;   // اعشار دو‌دقت — پیش‌فرض محاسبات
char   grade = 'A';       // یک بایت — در واقع یک عدد کوچک!
bool   ok    = true;      // با #include <stdbool.h>

printf("%zu\n", sizeof(int));   // ۴ — sizeof اندازه را «بایت» می‌دهد
```

نکته‌های مهم:
- `char` در C یک عدد است: `'A'` یعنی ۶۵. `grade + 1` یعنی `'B'`!
- `(int)7.9` برابر ۷ است — cast اعشار را «قطع» می‌کند، گرد نمی‌کند.
- `const double TAX = 0.09;` یعنی ثابتِ تغییرناپذیر.
- `unsigned char` از ۰ تا ۲۵۵ می‌شمارد؛ `signed char` از ۱۲۸- تا ۱۲۷.

📁 `examples/02_variables.c`

## فصل ۳ — عملگرها و اولویت

```c
10 / 3          // 3 — تقسیم صحیح! اعشار دور ریخته می‌شود
(double)10 / 3  // 3.333... — یکی از طرفین اعشاری
10 % 3          // 1 — باقیمانده
2 + 3 * 4       // 14 (اول ضرب)  |  (2 + 3) * 4 → 20
```

- مقایسه‌ها `0` یا `1` برمی‌گردانند.
- `&&` و `||` **short-circuit** دارند: `(x != 0) && (10/x > 1)` هرگز تقسیم بر صفر نمی‌کند.
- بیتی: `&` , `|` , `^` , `<<` , `>>` — برای ماسک‌ها و پرچم‌ها.
- سه‌تایی: `int max = (a > b) ? a : b;`
- `x++` (پس از استفاده اضافه می‌کند) و `++x` (قبل از استفاده اضافه می‌کند).

📁 `examples/03_operators.c`

## فصل ۴ — کنترل جریان

```c
if (score >= 90)      grade = 'A';
else if (score >= 70) grade = 'B';
else                  grade = 'F';

switch (day) {
    case 6:
    case 7:  printf("تعطیل"); break;   // بدون break، به case بعدی «سرریز» می‌شود!
    default: break;
}
```

- در C هر عددِ غیرصفر «درست» است: `if (count)` یعنی «اگر count مخالف صفر است».
- `switch` فقط روی اعداد صحیح/کاراکتر و enum کار می‌کند (نه رشته).

📁 `examples/04_conditionals.c`

## فصل ۵ — حلقه‌ها

```c
for (int i = 1; i <= 10; i++) { ... }   // مقدار؛ شرط؛ گام
while (n < 100) n *= 2;                 // تا وقتی شرط درست است
do { ... } while (cond);                // حداقل یک بار اجرا می‌شود
for (;;) { if (done) break; }           // حلقه‌ی بی‌نهایت کنترل‌شده
```

- `continue` فقط همان دور را رد می‌کند؛ `break` کل حلقه را می‌شکند.
- حلقه‌های تو در تو پایه‌ی جدول‌ها و ماتریس‌ها هستند.

📁 `examples/05_loops.c`

## فصل ۶ — آرایه‌ها

```c
int nums[5] = {10, 20, 30, 40, 50};  // طول ثابت، حافظه‌ی پیوسته
int grid[3][4];                      // آرایه‌ی دوبعدی = ۳ سطر × ۴ ستون
```

⚠️ **C مرز آرایه را چک نمی‌کند!** `nums[99` کامپایل می‌شود اما رفتارش «تعریف‌نشده» است (احتمالاً crash). طول آرایه را همیشه جدا نگه دارید و در same-scope با `sizeof(arr)/sizeof(arr[0])` حساب کنید.

📁 `examples/06_arrays.c`

## فصل ۷ — رشته‌ها در C

رشته در C نوع مستقل نیست: **آرایه‌ای از `char` که با `'\0'` تمام می‌شود**.

```c
char name[20] = "علی";       // کامپایلر خودش '\0' می‌گذارد
strlen(name);                 // طول «تا '\0'» — برای متن فارسی «بایت» می‌شمارد نه حرف!
strcpy(dst, src);  strcat(a, b);  strcmp(a, b);   // کپی، چسباندن، مقایسه
strtok(csv, ",");             // تکه‌کردن رشته
snprintf(buf, sizeof(buf), "x=%d", 42);          // sprintf امن
atoi("137");                  // رشته → عدد
```

- `strcmp` سه حالت دارد: `0` برابر، مثبت/منفی ترتیب الفبایی.
- حتماً `strncmp`/`snprintf` را به جای نسخه‌های بدون طول استفاده کنید — جلوگیری از «buffer overflow».

📁 `examples/07_strings.c`

## فصل ۸ — توابع

```c
int add(int a, int b);                    // prototype — اعلان از قبل
double average(const int *arr, int len);  // ورودی فقط‌خواندنی
void swap(int *a, int *b);                // خروجی از راه اشاره‌گر
static int helper(int x);                 // فقط داخل همین فایل
```

- C **pass-by-value** است: هر پارامتر «کپی» می‌شود. برای تغییر داده‌ی اصلی باید «آدرس» بفرستید (فصل بعد).
- توابع فقط یک مقدار برمی‌گردانند؛ چند خروجی = چند اشاره‌گر (`divmod(a, b, &q, &r)`).
- `static` روی تابع = مخفی از بقیه‌ی فایل‌ها؛ اولین قدم کپسوله‌سازی در C.

📁 `examples/08_functions.c`

## فصل ۹ — اشاره‌گرها (Pointers) — قلب C

اشاره‌گر متغیری است که «آدرس حافظه» را نگه می‌دارد. **همه‌چیزِ مهم C از همین‌جا می‌آید:**

```c
int age = 25;
int *p = &age;      // & یعنی «آدرسِ» — p آدرس age را دارد
*p = 30;            // * یعنی «محتوای آدرس» — age حالا ۳۰ شد!
int **pp = &p;      // اشاره‌گر به اشاره‌گر
int *q = NULL;      // NULL قبل از مقداردهی — همیشه چک کنید
const char *s = "hi";   // رشته‌ی literal فقط‌خواندنی
```

چرا بدون اشاره‌گر نمی‌شود زندگی کرد:
1. تغییر متغیرِ تابع دیگر (pass-by-reference دستی)
2. ساخت داده‌ی داینامیک با `malloc` (فصل ۱۱)
3. عبور آرایه/رشته/struct بدون کپی
4. function pointer → callback، Router، «شی‌گرایی دستی»

خطاهای کشنده: dereference کردن NULL، استفاده از اشاره‌گرِ تابعِ مرده (dangling) و فراموش‌کردن `free`.

📁 `examples/09_pointers.c` (درس مفصل — حتماً بخوانید)

## فصل ۱۰ — اشاره‌گر و آرایه

```c
int arr[6] = {...};
int *p = arr;         // نام آرایه ≡ آدرس خانه‌ی اول
*(p + 2) ≡ p[2] ≡ arr[2]
```

- `p + 1` یعنی «آدرس + sizeof(int) بایت» — pointer arithmetic با «خانه» کار می‌کند نه بایت.
- تفاوت دو اشاره‌گر = تعداد خانه‌های بینشان.
- آرایه به تابع «decay» می‌کند: `sum(int *arr, int len)` — طول را جدا بفرستید.
- `const int *p` محتوا قفل است؛ `int *const p` خود اشاره‌گر قفل است.

📁 `examples/10_pointer_array.c`

## فصل ۱۱ — حافظه‌ی داینامیک (درس مفصل)

```c
int *a = malloc(n * sizeof(int));      // گرفتن از heap (مقداردهی نمی‌شود)
int *z = calloc(n, sizeof(int));        // مثل malloc ولی همه صفر
a = realloc(a, new_size * sizeof(int)); // بزرگ/کوچک کردن
free(a); a = NULL;                      // آزاد + خنثی‌سازی
```

قوانین طلایی:
1. هر `malloc` دقیقاً یک `free` — وگرنه **memory leak**.
2. خروجی malloc ممکن است `NULL` باشد (حافظه تمام شده) — چک کنید.
3. «آرایه‌ی رشد‌پذیر» = آرایه + realloc دوبرابری: وقتی پر شد `capacity *= 2`. (Repository پروژه دقیقاً همین است.)
4. بعد از free، اشاره‌گر را `NULL` کنید.

📁 `examples/11_dynamic_memory.c` (درس مفصل — حتماً بخوانید)

## فصل ۱۲ — struct و typedef

struct یعنی چسباندن چند نوع به هم تا «رکورد» بسازیم — همان object در JS، اما بدون متد.

```c
typedef struct {
    int    id;
    char   title[64];
    double price;
} Product;

Product p = {1, "کتاب", 120.0};       // مقداردهی به ترتیب
Product b = {.id = 1, .price = 9.9};   // مقداردهی نام‌دار
```

- `p.id` دسترسی مستقیم؛ با اشاره‌گر `p->id` (مخفف `(*p).id`).
- struct با انتساب «کپی» می‌شود — دو آبجکت مستقل.
- آرایه‌ای از structها = جدول داده؛ پایه‌ی Repository و مدل‌های پروژه.

📁 `examples/12_structs.c`

## فصل ۱۳ — struct و اشاره‌گر: «شی‌گرایی دستی»

C کلاس ندارد، اما می‌شود همان نتیجه را گرفت:

```c
void account_deposit(Account *self, int amount) {   // self ≈ this
    self->balance += amount;                        // «متد» روی شیء
}
Account a = account_create("سارا", 1000);            // «سازنده»
account_deposit(&a, 500);                            // فراخوانی متد
```

- الگوی `object_method(Object *self, ...)` در کل پروژه‌ی پایانی تکرار می‌شود.
- برای تغییر شیء حتماً `&a` بفرستید؛ struct بدون اشاره‌گر فقط «کپی» می‌شود.

📁 `examples/13_struct_pointer.c`

## فصل ۱۴ — union و enum

```c
enum Role { ROLE_READER, ROLE_AUTHOR, ROLE_ADMIN };   // 0,1,2 — وضعیت‌های نام‌دار
union { int i; float f; char b[4]; } u;               // همه یک حافظه‌ی مشترک
u.i = 0x41424344;   // حالا u.b[0] همان بایت اول است!
```

- enum برای نقش/وضعیت (draft, published, deleted) — در switch کامل مدیریتش کنید.
- union فقط «یک» فیلدش معتبر است؛ الگوی «tagged union» (union + enum برچسب) نسخه‌ی C برای variant است.

📁 `examples/14_union_enum.c`

## فصل ۱۵ — Function Pointer: callback و شی‌گرایی واقعی

تابع هم آدرس دارد! function pointer یعنی رفتار را «داده» مثل عدد جابه‌جا کنیم.

```c
typedef int (*BinOp)(int, int);      // امضا را typedef کنید
BinOp ops[3] = { add, mul, max };     // جدول توزیع — به‌جای switch!
apply("mul", ops[1], 12, 7);          // فراخوانی از راه اشاره‌گر
```

- callback با context: `transform(int v, void *ctx)` — `void*` یعنی «اشاره‌گر به هرچیزی».
- struct + function pointer = آبجکت با «متد تزریقی» (استراتژی).
- **این درس ستون فقرات فصل‌های ۱۹ تا ۲۲ و کل پروژه است.**

📁 `examples/15_function_pointers.c`

## فصل ۱۶ — کار با فایل

```c
FILE *f = fopen(path, "w");        // r خواندن | w نوشتن | a افزودن | b باینری
if (f == NULL) { ... }             // همیشه چک کنید!
fprintf(f, "id=%d\n", 1);
while (fgets(line, sizeof(line), f)) { ... }   // خواندن خط‌به‌خط
fwrite(&rec, sizeof(Rec), 1, f);    // نوشتن باینری struct
fclose(f);                         // بدون بستن، داده در دیسک نمی‌نشیند
```

📁 `examples/16_file_io.c`

## فصل ۱۷ — پیش‌پردازنده و چند‌فایلی شدن

```c
#define MAX_USERS 100
#define SQUARE(x)  ((x) * (x))        // macro — پارامترها را پرانتز بگذارید!
#define LOGD(...)  do { printf(__VA_ARGS__); } while (0)
```

- جداسازی **header (.h) = اعلان** و **source (.c) = پیاده‌سازی** پایه‌ی پروژه‌های بزرگ C است.
- **include guard** (`#ifndef X_H / #define X_H / #endif`) از تعریف تکراری جلوگیری می‌کند.
- `#ifdef DEBUG` برای کدی که فقط در حالت دیباگ کامپایل شود.

📁 `examples/17_preprocessor.c` + `examples/math17.h`

## فصل ۱۸ — varargs (تعداد آرگومان متغیر)

```c
int sum(int count, ...) {
    va_list args; va_start(args, count);
    for (int i = 0; i < count; i++) total += va_arg(args, int);
    va_end(args); return total;
}
sum(3, 10, 20, 30);   // 60
```

`printf` خودش با همین مکانیزم ساخته شده. تعداد آرگومان‌ها را با شمارنده یا مقدار NULL پایانی به تابع بگویید.

📁 `examples/18_varargs.c`

## فصل ۱۹ تا ۲۲ — الگوهای فایل زمینه در C

حالا همه‌ی ابزارها را داریم؛ چهار سیستم کلیدی فایل زمینه را با C خالص می‌سازیم:

| مثال | سیستم فایل زمینه | # | تکنیک C |
|------|-------------------|---|---------|
| `19_router.c` | Routing System | 1, 3, 4, 6 | جدول مسیرها + function pointer هندلر |
| `20_container.c` | Service Container + DI | 7, 8, 18 | آرایه‌ی سرویس + factory function pointer + singleton |
| `21_middleware.c` | Middleware System | 5 | زنجیره‌ی function pointer ها با جدول و index |
| `22_event_listener.c` | Event + Observer | 11, 12, 13 | کانال‌های رویداد + آرایه‌ی function pointer شنونده |

این‌ها نسخه‌ی آموزشیِ کوچک همان چیزی هستند که در پروژه به‌صورت کامل و چند‌فایلی ساخته می‌شود. هر فایل را کامپایل و اجرا کنید و خروجی را با کد مقایسه کنید.

## فصل ۲۳ — پروژه‌ی پایانی: مینی‌فریم‌ورک `minifw`

پروژه در `project/` قرار دارد و شامل:

- **Routing System** — جدول مسیرها با متد GET/POST/PUT/DELETE/PATCH + پارامتر `/articles/{id}`
- **Request/Response** — مدل HTTP با status و body
- **Middleware Pipeline** — logger ، auth ، rate-limiter ساده
- **Container/DI دستی** — هسته‌ی اپ به‌صورت singleton و تزریق در توابع
- **Validation** — اعتبارسنجی دستی با پیام فارسی (422)
- **Auth** — register/login + token تولیدی ساده (بدون کتابخانه) + Role/Policy
- **Repository** — آرایه‌ی داینامیک (malloc/realloc) + Soft Delete با flag
- **Event/Queue** — رویدادها و jobهای آرایه‌ای با retry
- **CMS کامل** — Article ، Comment ، Like ، Moderation ، Dashboard

📄 مستندات کامل معماری، اجرا و مسیرهای API در `project/README.md`.

```bash
cd project && make run    # کامپایل + اجرا + نوشتن demo-output.txt
```

---

## تمرین‌های پایانی

1. مثال `19_router.c` را گسترش دهید: مسیر `POST /articles/:id/like` با هندلر جدید اضافه کنید.
2. یک middleware ساده RateLimiter بنویسید: بیش از ۵ درخواست از یک token در ۱۰ فراخوانی = 429 (آرایه‌ی شمارنده کافی است).
3. در `20_container.c` سرویس جدید `mailer` ثبت کنید که `logger` را تزریقی بگیرد.
4. در `22_event_listener.c` رویداد `user.deleted` اضافه کنید که کش و audit هر دو واکنش نشان دهند.
5. در پروژه، دسترسی `PUT /articles/{id}` را طوری تغییر دهید که admin هم بتواند مقاله‌ی دیگران را ویرایش کند (Policy).

> 💡 پاسخ تمرین ۱، ۳ و ۴ الگوی کاملاً مشابه در کدها دارد؛ تمرین‌های ۲ و ۵ را خودتان انجام دهید و با پروژه مقایسه کنید.

موفق باشید! 🚀
