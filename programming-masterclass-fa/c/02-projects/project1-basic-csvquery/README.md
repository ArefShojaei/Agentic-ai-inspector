# پروژهٔ ۱ — csvquery: ابزار پرس‌وجو از فایل‌های CSV (مقدماتی)

## معرفی و هدف

`csvquery` یک ابزار خط فرمان (CLI) کوچک اما واقعی است که فایل CSV را می‌خواند و به شما اجازه می‌دهد مثل یک «SQL کوچک» روی آن پرس‌وجو کنید: فیلتر (`--where`)، انتخاب ستون (`--select`)، مرتب‌سازی (`--sort`) و گزارش آماری (`--stats`).

هدف آموزشی این پروژه، تبدیل دانش فصل‌های ۴ تا ۹ آموزش اصلی به یک برنامهٔ کامل است: نه یک snippet ده‌خطی، بلکه کدی که ساختار چندفایلی، مدیریت خطا و قرارداد ownership دارد — یعنی همان چیزهایی که «کد C حرفه‌ای» را از «کد تمرینی» جدا می‌کند.

```
./csvquery data.csv --where "age>30" --select name,age --sort age
```

## مفاهیم آموزشی مرتبط (ارجاع به فصل‌های آموزش اصلی)

| مفهوم | فصل | محل استفاده در این پروژه |
|---|---|---|
| جداسازی .h/.c و API | فصل ۴ | `csv.h` (public) در برابر `csv.c` (static helpers) |
| opaque struct / PIMPL | فصل ۸ | `typedef struct csv_table csv_table;` در هدر |
| dynamic array of structs | فصل‌های ۵ و ۷ | رشد هندسی `t->rows` با `realloc` |
| function pointer | فصل ۸ | `csv_pred` (شرط فیلتر) و `csv_cmp` (comparator) |
| qsort | فصل ۸ | `csv_sort` |
| رشته‌ها و پارس دستی | فصل ۵ | `split_line` بدون strtok (بدون جهش بافر) |
| getline | فصل ۹ | خواندن خط‌های CSV با بافر رشدکننده |
| گزارش خطا با errno | فصل ۱۱ | بازگشت `NULL`/`-1` + `strerror(errno)` |
| ownership و cleanup | فصل ۱۲ | `csv_destroy` به‌عنوان تنها مسیر آزادسازی |

## معماری و ساختار

```
project1-basic-csvquery/
├── csv.h        ← 40 خط — public API (opaque handle + function pointer typedef ها)
├── csv.c        ← 238 خط — بارگذاری، پارس، فیلتر، مرتب‌سازی (کتابخانه)
├── csvquery.c   ← 307 خط — CLI: پارس آرگومان، predicates، گزارش‌ها (ابزار)
├── data.csv     ← دادهٔ نمونهٔ ۱۰ سطری
├── Makefile     ← build / test / asan / clean
└── README.md    ← همین فایل
```

جریان داده:

```
data.csv → getline → split_line → csv_table (مالک همهٔ رشته‌ها)
      → csv_filter(pred, ctx)  → آرایهٔ csv_row* منطبق
      → csv_sort(cmp, ctx)     → qsort روی آرایهٔ اشاره‌گرها
      → خروجی / --stats
```

**تصمیم طراحی ۱ — کتابخانه/ابزار جدا:** منطق CSV در `csv.c` کتابخانه است (بدون خروجی process، فقط errno) و `csvquery.c` ابزار CLI است که تصمیم نمایش/exit می‌گیرد. این همان فرق library و tool است که در فصل ۱۲ بحث شد.

**تصمیم طراحی ۲ — qsort و context:** `qsort` استاندارد context ندارد؛ ما context (شمارهٔ ستون و نوع مقایسه) را با `void *userdata` به predicate/comparator می‌دهیم و با یک `cmp_thunk` کوچک به `qsort` وصل می‌کنیم. راه حرفه‌ای‌تر `qsort_r` است (در تمرین‌ها).

**تصمیم طراحی ۳ — پارس دستی:** به‌جای `strtok` (که بافر ورودی را جهش می‌دهد و state سراسری دارد)، `split_line` خودش با `strchr` فیلدها را می‌برد و کپی تازه می‌گیرد — درس فصل ۵ دربارهٔ ownership رشته‌ها.

## پیش‌نیازها

- gcc و make (`sudo apt install -y build-essential`)
- اختیاری: valgrind برای تست نشت حافظه

## build و run (لینوکس — قابل کپی)

```bash
cd 02-projects/project1-basic-csvquery

# کامپایل (با -Wall -Wextra؛ باید بدون warning باشد)
make

# اجرای ساده — کل جدول
./csvquery data.csv

# فیلتر: سطرهایی که age>30
./csvquery data.csv --where "age>30"

# فیلتر + انتخاب ستون
./csvquery data.csv --where "age>30" --select name,age

# مرتب‌سازی بر اساس age (عددی) یا name (الفبایی)
./csvquery data.csv --sort age --select name,age
./csvquery data.csv --sort name --select name

# گزارش آماری همهٔ ستون‌ها (ستون‌های عددی: count/min/sum/mean)
./csvquery data.csv --stats

# ترکیبی
./csvquery data.csv --where "age<30" --sort age --select name,age,score

# smoke-test ها (خروجی‌های نمونهٔ بالا را یک‌جا اجرا می‌کند)
make test

# تست با AddressSanitizer (نباید هیچ خطایی بدهد)
make asan

# تست نشت با valgrind (در صورت نصب بودن)
valgrind --leak-check=full ./csvquery data.csv --where "age>30" --sort age

# پاک‌سازی
make clean
```

کدهای خروج (exit status): `0` موفق، `1` خطای اجرا (فایل/آرگومان)، `2` خطای استفاده — قرارداد رایج ابزارهای یونیکسی.

## توضیح بخش‌های کلیدی کد

### csv.c — `split_line`

```c
const char *comma = strchr(p, ',');
size_t len = comma ? (size_t)(comma - p) : strlen(p);
```

pointer arithmetic فصل ۶ در عمل: فاصلهٔ اشاره‌گر به کاما از ابتدای فیلد، طول فیلد را می‌دهد. هر فیلد trim می‌شود (فاصله/تب اول و آخر)، در بافر heap کپی می‌شود و NUL می‌گیرد. آرایهٔ cells با رشد هندسی (`cap *= 2`) گسترش می‌یابد — الگوی استاندارد فصل ۱۲.

### csv.c — `csv_load` با مسیر خطای واحد

تابع `goto fail` دارد (فصل ۳): هر شکست (fopen، calloc، هدرِ بد) به یک نقطهٔ cleanup می‌رود؛ چون `calloc` برای zero-init استفاده شده، آزادسازی جزئی همیشه امن است. getline بافر `line` را مدیریت می‌کند و در پایان یک `free(line)` کافی است.

### csv.h — قرارداد ownership

```c
csv_table *csv_load(const char *path);   /* caller must csv_destroy() */
void       csv_destroy(csv_table *t);    /* frees rows, cells, headers, table */
```

جدول **مالک** همهٔ رشته‌هاست؛ خروجی `csv_filter` فقط اشاره‌گر به سطرهای داخل جدول است (borrow، نه ownership) — پس آزادسازی فقط از `csv_destroy` می‌گذرد. هیچ double-free ممکن نیست چون مسیر free یکی است.

### csvquery.c — predicates به‌عنوان function pointer

```c
typedef int (*csv_pred)(const csv_row *row, void *userdata);
```

`--where "age>30"` یک `pred_ctx` (ستون + مقدار + عملگر) می‌سازد و تابع `pred_gt` را به `csv_filter` می‌دهد. اضافه‌کردن عملگر جدید (`>=`، `!=`) یعنی نوشتن یک تابع ۵ خطی — بدون دست‌زدن به `csv.c`. این همان extensibilityِ جدول‌های function-pointer است.

### csvquery.c — انتخاب نوع مرتب‌سازی

comparator اولین سطر را با `strtol` امتحان می‌کند؛ اگر عددی بود `cmp_numeric` وگرنه `cmp_lexical` انتخاب می‌شود — تصمیم runtime با function pointer، چیزی که در زبان‌های dynamic عادی است و در C هم فقط چند خط.

## محدودیت‌های شناخته‌شده (و چرا)

- **فیلدهای نقل‌قولی `"a,b"` پشتیبانی نمی‌شوند** — CSV کامل (RFC 4180) نیاز به state machine دارد؛ تمرین ۳.
- **شرط‌ها فقط عدد صحیح‌اند** (`age>30`)؛ مقایسهٔ رشته‌ای و عملگرهای بیشتر — تمرین ۱ و ۲.
- **--stats اعداد اعشاری را صحیح می‌شمارد** (score=18.5 → 18) — تمرین ۴.
- سطرهای با تعداد سلول متفاوت فقط warning می‌گیرند و رد نمی‌شوند (سیاست lenient).

## تمرین‌های گسترش

1. **عملگرهای بیشتر:** `>=`، `<=`، `==`، `!=` را به `parse_where` اضافه کنید؛ برای هرکدام یک `pred_*` بنویسید و در جدول dispatch قرار دهید.
2. **مقایسهٔ رشته‌ای در --where:** `city==Tehran` — نیازمند تمایز نوع مقدار در `pred_ctx` و predicate متنی.
3. **پشتیبانی از فیلدهای quoted:** `split_line` را به یک state machine کوچک تبدیل کنید که `"a,b"` را یک فیلد بشمارد و `""` را به `"` تبدیل کند (RFC 4180).
4. **--stats اعشاری:** نسخهٔ `strtod`-محور `csv_cell_as_long` بسازید و میانگین/min/max را با double گزارش کنید.
5. **خروجی فرمت‌های دیگر:** `--format json` (با escaping رشته‌ها) و `--limit N` برای صفحه‌بندی.
6. **--where ترکیبی:** پرس‌وجوی `age>30 AND city==Tehran` (پارس بولی ساده + ترکیب predicate ها).
7. **جایگزینی qsort با qsort_r** تا context به‌جای متغیر سراسری `g_cmp` پاس شود — کد قابل استفاده در برنامه‌های چندنخی می‌شود.
8. **بهبود CLI با getopt_long:** پارس آرگومان دستی را با `getopt_long` استاندارد POSIX جایگزین کنید و `--help` کامل بنویسید.
