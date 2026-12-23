# پروژهٔ ۲ — mymalloc: پیاده‌سازی تخصیص‌گر حافظه روی mmap (متوسط)

## معرفی و هدف

در این پروژه «از آن‌طوی میز» می‌نشینیم: به‌جای استفاده از `malloc`، خودمان یکی می‌نویسیم! `mymalloc` یک heap allocator کامل است که مستقیم با `mmap(2)` از کرنل حافظه می‌گیرد و `my_malloc/my_free/my_calloc/my_realloc` را با همان قراردادهای `malloc` پیاده می‌کند — به‌علاوه ابزار دیباگ (heap walker) و شمارنده‌های آماری برای تست.

هدف آموزشی: وقتی این پروژه را تمام کنید، دیگر `malloc` برایتان «جادو» نیست — می‌دانید زیرش header، free-list، split و coalesce است. این عمیق‌ترین درس فصل‌های ۶ و ۷ آموزش اصلی است، چون تمام pointer arithmetic و مفاهیم ownership را در یک جا به کار می‌گیرد.

```
برنامهٔ شما  →  my_malloc/my_free  →  free-list + header ها  →  mmap(2)  →  کرنل
```

## مفاهیم آموزشی مرتبط (ارجاع به فصل‌ها)

| مفهوم | فصل | استفاده |
|---|---|---|
| pointer arithmetic | فصل ۶ | `payload_to_hdr` / `hdr_to_payload` / `next_block_phys` |
| alignment | فصل ۷ | `align_up`؛ payload همیشه ۱۶-بایتی aligned |
| header layout در حافظه | فصل ۸ | struct `hdr_t` با magic/size/flags |
| magic number برای یکپارچگی | فصل ۱۲ (defensive) | تشخیص double-free و pointer قلابی |
| mmap و syscall | فصل ۱۱ | گرفتن region از کرنل |
| مفهوم free-list | فصل ۷ | لیست پیوندی داخل payload بلوک‌های آزاد |
| split / coalesce | — | هستهٔ الگوریتم؛ مثل همهٔ allocator های واقعی |

## معماری و ساختار

```
project2-intermediate-mymalloc/
├── mymalloc.h    ← 29 خط — public API
├── mymalloc.c    ← 350 خط — خودِ allocator
├── test.c        ← 189 خط — ۸ تست الگوریتمی (شامل leak-check با شمارنده)
├── bench.c       ← 100 خط — benchmark در برابر malloc سیستم
└── Makefile      ← build / check / run-bench / asan / clean
```

### Layout حافظه

```
 یک region (۱MiB) از mmap:
┌──────────────┬─────────────────────────────────────────────────┐
│ region_t     │ block │ block │ block │ ... (تا انتهای region)  │
│ (bookkeeping)│ hdr+  │ hdr+  │ hdr+  │                          │
└──────────────┴───────┴───────┴───────┴─────────────────────────┘
هر بلوک:
┌───────────────────────────┬────────────────────────────────────┐
│ hdr_t (32B، aligned)      │ payload (اندازهٔ دلخواه، 16-aligned)│
│ magic │ flags │ size │ next│ ← وقتی بلوک آزاد است، بخشی از      │
└───────────────────────────┴──── payload به‌عنوان next_free کار   │
                               می‌کند (free-list داخل خود حافظه!)
```

- **magic** (`0x4D594D41`): هر payload یک هدر دارد؛ `my_free` با چک magic تشخیص می‌دهد که pointer واقعاً مال ماست و double-free را گزارش می‌کند (نه کرش خاموش).
- **flags**: بیت ۰ = آزاد/زنده، بیت ۱ = آخرین بلوک region (برای پیمایش فیزیکی در `my_heap_walk`).
- **size**: اندازهٔ payload (aligned). «بلوکِ بعدی فیزیکی» = `h + 32 + h->size` — تمام منطق با همین یک فرمول pointer arithmetic ساخته شده.

### الگوریتم‌ها

- **my_malloc:** `align_up(size)` → جست‌وجوی **first-fit** در free-list → unlink + **split** (اگر باقیمانده ≥ header + ۱۶ بایت، به یک بلوک آزاد جدید تقسیم می‌شود) → اگر بلوکی نبود، `mmap` یک region تازه.
- **my_free:** چک magic و double-free → mark آزاد → **coalesce** با بلوک بعدیِ آزاد (ادغام با قبلی انجام نمی‌شود — تمرین ۳!) → push به free-list.
- **my_realloc:** سه مسیر: بزرگ‌شدن با **جذب بلوک آزاد بعدی** (اگر ممکن باشد، بدون کپی!)، کوچک‌شدن با split، و در غیر این صورت allocate-copy-free کلاسیک.
- **my_calloc:** چک overflow ضرب (`nmemb > SIZE_MAX/size`) سپس `my_malloc` + `memset`.

## پیش‌نیازها

- gcc، make (`sudo apt install -y build-essential`)
- لینوکس (به‌خاطر `mmap` و `MAP_ANONYMOUS`)

## build و run (لینوکس — قابل کپی)

```bash
cd 02-projects/project2-intermediate-mymalloc

# کامپایل (بدون warning با -Wall -Wextra)
make

# اجرای تست‌ها (۸ تست؛ انتظار: RESULT: PASS)
./test
# یا: make check

# اجرای benchmark در برابر malloc سیستم
./bench
# یا: make run-bench

# اجرای تست با AddressSanitizer/UBSan
make asan

# پاک‌سازی
make clean
```

خروجی مورد انتظار `./test`:

```
[test 1] basic alloc/free + counters
  ok  : my_malloc(100) returns non-NULL
  ...
[test 6] many allocations + leak check
  ok  : leak check: counter is zero after freeing all
...
RESULT: PASS: 0 failure(s)
```

در test 7 عمداً یک double-free انجام می‌شود تا ببینید allocator به‌جای کرش، پیام `DOUBLE FREE detected` می‌دهد — این همان defensive programming فصل ۱۲ است.

خروجی مورد انتظار `./bench` (اعداد به‌نسخهٔ شما و بار سیستم بستگی دارد):

```
round  malloc (ms)  my_malloc    ratio
1      0.5x         0.2x         0.4x
...
```

## توضیح بخش‌های کلیدی کد

### mymalloc.c — `payload_to_hdr` / `hdr_to_payload`

```c
static hdr_t *payload_to_hdr(void *p)  { return (hdr_t *)((char *)p - HDR_SIZE_AL); }
static void  *hdr_to_payload(hdr_t *h) { return (char *)h + HDR_SIZE_AL; }
```

دو خط، کل پروژه را ممکن می‌کنند: کاربر فقط payload را می‌بیند؛ allocator با کم‌کردن اندازهٔ header از pointer کاربر، metadata خودش را پیدا می‌کند. دقیقاً همان کاری که glibc با `chunk header` می‌کند.

### mymalloc.c — `split_block`

```c
if (h->size < need + HDR_SIZE_AL + MIN_BLOCK)
    return;                    /* remainder too small — keep it (internal fragmentation) */
hdr_t *rest = (hdr_t *)((char *)hdr_to_payload(h) + need);
```

بلوک بزرگ به «اندازهٔ درخواست + باقیمانده» شکسته می‌شود؛ باقیمانده به free-list برمی‌گردد. اگر باقیمانده برای ساخت بلوک جدید خیلی کوچک باشد، داخل همان بلوک می‌ماند (internal fragmentation) — تصمیم آگاهانه که همهٔ allocator ها می‌گیرند.

### mymalloc.c — `coalesce`

وقتی بلوکی آزاد می‌شود، بلوک **بعدیِ** فیزیکیِ آزاد در آن ادغام می‌شود (ادغام با قبلی نیاز به linked-list دوسویه یا boundary tag دارد — تمرین). این کد الگوی unlink از linked-list تکی را هم نشان می‌دهد:

```c
for (hdr_t **pp = &g_free_list; *pp; pp = &(*pp)->next_free)
    if (*pp == nb) { *pp = nb->next_free; break; }
```

ترفند `pointer-to-pointer` برای حذف گره بدون نگه‌داشتن گره قبلی — یکی از الگوهای کلاسیک C.

### mymalloc.c — `my_realloc` (سه مسیر)

اول بزرگ‌شدن «درجا» با جذب همسایهٔ آزاد (سریع‌ترین حالت، بدون memcpy)، بعد کوچک‌شدن درجا با split، و در نهایت allocate-copy-free — با حفظ قرارداد مهم: «اگر realloc شکست خورد، بلوک اصلی معتبر می‌ماند» (فصل ۷).

### test.c — تست leak با شمارنده

`my_alloc_count()` تعداد بلوک‌های زنده را می‌شمارد. تست ۶ بعد از آزادسازی همه چیز چک می‌کند که شمارنده صفر است — این «شمارنده» همان ایده‌ای است که valgrind و ASan با ابزارهای سنگین‌تر انجام می‌دهند. تست‌های ۳ و ۴ هم با شمارش `mmap` ها (هر region یک syscall) ثابت می‌کنند که split و coalesce واقعاً کار می‌کنند (بدون region اضافه).

### bench.c — الگوی کار واقعی

تخصیص‌های تصادفی با توزیع واقع‌گرایانه (۷۰٪ کوچک، ۲۵٪ متوسط، ۵٪ بزرگ) و آزادسازی درهم — همان الگویی که باعث fragmentation واقعی می‌شود. با `clock_gettime(CLOCK_MONOTONIC)` اندازه‌گیری می‌شود؛ نتیجهٔ جالب: در این الگوی ساده my_malloc حتی می‌تواند از glibc سریع‌تر باشد (free-list کوتاه، بدون قفل، بدون tcache) — ولی برای چه هزینه‌ای؟ (پاراگراف تفسیری آخر bench را بخوانید.)

## محدودیت‌های شناخته‌شده (آگاهانه، برای آموزش)

- **ادغام فقط رو به جلو:** بلوکِ آزاد با بلوکِ آزادِ قبلیِ خود merge نمی‌شود (نیاز به list دوسویه/boundary tags). نتیجه را در test 6 ببینید: جفت‌بلوک‌های ۲۸۸ بایتی به‌جای یک بلوک بزرگ.
- **first-fit خطی:** جست‌وجوی O(n) — برای free-list های طولانی کند (glibc از bins با size class استفاده می‌کند).
- **thread-safe نیست:** بدون قفل؛ glibc از arenas per-thread دارد.
- **region خالی به کرنل پس داده نمی‌شود** (mmap نگه می‌داریم) — glibc بلوک‌های بزرگ را munmap می‌کند.
- **اندازه‌های بزرگ‌تر از ۱MiB پشتیبانی نمی‌شوند** (تمرین ۶).

## تمرین‌های گسترش

1. **دوبارهٔ free-list:** free-list را دوسویه (prev/next در header) کنید و coalesce رو به عقب را اضافه کنید؛ test 6 باید بعد از آن فقط «چند بلوک بزرگ» بدهد نه ۲۵۰ بلوک ۲۸۸.
2. **best-fit و address-ordered:** به‌جای first-fit، بهترین تطابق را پیدا کنید و free-list را مرتب نگه دارید؛ بنچمارک قبل/بعد را مقایسه کنید و اثر fragmentation را اندازه بگیرید.
3. **segregated free-list (size classes):** چند لیست جدا برای بازه‌های اندازه (۱۶، ۳۲، ۶۴، …) — این همان کاری است که tcache/bins در glibc می‌کنند.
4. **thread safety:** با `pthread_mutex_t` یک قفل سراسری اضافه کنید؛ بعد با per-thread arena بهبودش بدهید.
5. **آزادسازی region خالی:** اگر همهٔ بلوک‌های یک region آزاد شدند، با `munmap` به کرنل پسش بدهید و تأثیرش را روی `/proc/self/statm` (یا `my_mmap_calls`) ببینید.
6. **تخصیص‌های بزرگ:** برای درخواست‌های > ۱MiB به‌جای region عمومی، یک mmap اختصاصی با header همان بلوک بگیرید (مثل کاری که glibc با `mmap_threshold` می‌کند).
7. **بازیابی به‌جای کرش در memory corruption:** یک حالت «سخت‌گیر» بسازید که در production پیام magic را فقط لاگ کند ولی در build دیباگ abort شود — با `#ifdef MYMALLOC_STRICT`.
8. **تست فشار (stress test) مقایسه‌ای با glibc:** برنامه‌ای بنویسید که همان دنبالهٔ عملیات را هم روی `malloc` و هم `my_malloc` اجرا کند و محتوای همهٔ بلوک‌ها را بعد از هر مرحله چک کند (invariant testing).
