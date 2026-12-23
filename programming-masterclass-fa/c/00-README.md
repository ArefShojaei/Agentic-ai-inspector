# بستهٔ آموزشی زبان C — از متغیر تا Mini OS

این پوشه یک بستهٔ کامل و خودکفای آموزش زبان C به زبان فارسی است که برای توسعه‌دهنده‌ای طراحی شده که یک زبان سطح‌بالا (مثل Python، Java یا Go) را بلد است و حالا می‌خواهد C را «درست» یاد بگیرد — یعنی با فهم عمیق از حافظه، pointer، ABI سیستم‌عامل و الگوهای مهندسی نرم‌افزار در C.

## ساختار بسته

```
c/
├── 00-README.md                 ← همین فایل؛ معرفی، نقشهٔ محتوا، پیش‌نیازها
├── 01-tutorial/
│   ├── README.md                ← آموزش جامع ۱۲ فصلی (سند اصلی بسته)
│   └── examples/                ← ~۲۰ برنامهٔ کوچک قابل‌اجرا، یکی‌به‌یکی مرتبط با فصل‌ها
└── 02-projects/
    ├── project1-basic-csvquery/     ← ابزار CLI پرس‌وجو از CSV (مقدماتی)
    ├── project2-intermediate-mymalloc/ ← پیاده‌سازی malloc/free روی mmap (متوسط)
    └── project3-advanced-minios/    ← Mini OS واقعی x86 در QEMU (پیشرفته)
```

## نقشهٔ محتوا

| بخش | محتوا | مناسب برای |
|---|---|---|
| 01-tutorial/README.md | ۱۲ فصل: از hello world تا fork/signal و Makefile | یادگیری گام‌به‌گام |
| 01-tutorial/examples/ | کدهای مستقل قابل کامپایل با `gcc -Wall -Wextra` | تمرین عملی هر فصل |
| project1 (csvquery) | dynamic array، function pointer، qsort، parsing | تثبیت فصل‌های ۴ تا ۹ |
| project2 (mymalloc) | header/free-list/split/coalesce، mmap، benchmark | تسلط بر فصل‌های ۶ و ۷ |
| project3 (minios) | bootloader، GDT/IDT، VGA، interrupt، shell | کاربست فصل‌های ۱۰ و ۱۱ در سطح سخت‌افزار |

## پیش‌نیازها

- **سیستم‌عامل:** لینوکس (توزیع‌های مبتنی بر Debian/Ubuntu یا Arch). تمام کدها با API های POSIX نوشته شده‌اند.
- **کامپایلر:** `gcc` (نسخهٔ ۱۲ به بالا توصیه می‌شود). نصب:
  ```bash
  sudo apt update && sudo apt install -y build-essential
  ```
  کلیدهای کامپایل که در سراسر این بسته استفاده می‌شوند: `gcc -Wall -Wextra -g -O2` — همیشه با `-Wall -Wextra` کامپایل کنید؛ در C، warning یعنی باگِ در حال رشد.
- **ابزارهای جانبی (اختیاری اما توصیه‌شده):**
  ```bash
  sudo apt install -y valgrind gdb make
  ```
- **فقط برای project3 (minios):**
  ```bash
  sudo apt install -y nasm qemu-system-x86
  ```
  (اگر بیلد کرنل ۳۲ بیتی می‌خواهید: `gcc-multilib` یا cross-compiler `i686-elf-gcc`.)

## راهنمای مطالعه (پیشنهادی)

1. فصل‌های ۱ تا ۵ را بخوانید و در کنار هر فصل، فایل‌های `examples/ch*.c` را کامپایل و اجرا کنید.
2. فصل ۶ (pointer) را **آهسته** بخوانید؛ این فصل قلب C است. اگر لازم شد دو بار بخوانید — طبیعی است.
3. فصل‌های ۷ و ۸ را همراه با `valgrind` تمرین کنید.
4. بعد از فصل ۹، **project1** را بسازید و گسترش دهید.
5. بعد از فصل‌های ۱۰ و ۱۱، **project2** و سپس **project3** را انجام دهید.

## قراردادهای نگارشی

- متن فارسی با اصطلاحات فنی پرکاربرد به لاتین (pointer، heap، syscall، …) نوشته شده است.
- کدها کامنت ترکیبی دارند: توضیحات آموزشی به فارسی + کامنت‌های تکنیکال کوتاه به انگلیسی.
- تمام مثال‌ها با `-Wall -Wextra` بدون warning (مگر موارد عمدی آموزشی که ذکر شده) کامپایل می‌شوند.

## وضعیت QA این بسته

تمام مثال‌ها و پروژه‌های ۱ و ۲ روی `gcc 14.2.0 (Debian)` کامپایل و اجرا و تست شده‌اند. پروژهٔ ۳ (minios) در محیطی که `nasm` و `qemu` در دسترس نبودند، تا حد امکان (کامپایل کرنل با `gcc -m32 -ffreestanding`) بررسی شده است؛ جزئیات در `02-projects/project3-advanced-minios/QA-NOTES.md`.
