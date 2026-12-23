# پروژهٔ ۳ — Mini OS: سیستم‌عامل کوچک واقعی x86 در QEMU (پیشرفته)

## معرفی و هدف

این پروژه یک **سیستم‌عامل واقعیِ boot شونده** است — نه شبیه‌سازی، نه «برنامه‌ای که خودش را OS بنامد». فایل `os.img` روی یک ماشین x86 (یا QEMU) boot می‌شود: bootloader دو مرحله‌ای، ورود به protected mode، کرنل C با درایور VGA، جدول interrupt، پشتیبانی صفحه‌کلید و یک mini shell تعاملی.

هدف آموزشی: دیدنِ «سمت مخالف» همهٔ چیزهایی که در آموزش اصلی (فصل‌های ۱۰ و ۱۱) دربارهٔ برنامه‌های user-space گفتیم. اینجا خودِ سکو را می‌سازیم: جایی که `printf` وجود ندارد، چون هنوز هیچ‌کس آن را برای شما ننوشته است. بعد از این پروژه، «runtime» و «سیستم‌عامل» دیگر جعبهٔ سیاه نیستند.

## خروجی مورد انتظار

```
[stage1] Mini OS boot
[stage1] stage2 loaded
[stage2] loading kernel...
[stage2] entering protected mode
*** Mini OS 0.1 — Persian C Course, project 3 ***
boot: stage1 -> stage2 -> protected mode -> kmain @ 0x10000
vga:   text mode 80x25 @ 0xB8000, hardware cursor enabled
idt:   256 gates, PIC remapped, IRQ1 (keyboard) armed

type 'help' and press Enter.
mini-os> help
commands:
  help    this text
  echo    echo <text>
  clear   clear screen
  mem     memory map info
mini-os> echo salam donya!
salam donya!
```

## مفاهیم آموزشی (پیوند با آموزش اصلی)

| مفهوم | فصل آموزش | در این پروژه |
|---|---|---|
| freestanding C بدون libc | فصل ۱ (chain کامپایل) | `gcc -m32 -ffreestanding -nostdlib` |
| memory layout و آدرس‌ها | فصل ۷ | کرنل در 0x10000، stack در 0x90000 |
| نوشتن مستقیم در حافظه (pointer خام!) | فصل ۶ | `VGA_MEM = 0xB8000` — قلب درایور صفحه |
| struct و layout دقیق | فصل ۸ | `struct idt_entry` — packed و بدون padding |
| inline asm | فصل ۱۱ | `outb/inb/lidt/hlt` |
| interrupt و event-driven | فصل ۱۱ | IDT، PIC، IRQ صفحه‌کلید |
| startup و CRT0 | فصل ۱۲ | صفرکردن `.bss` در `kmain` (کاری که crt0 می‌کند) |

## معماری و ساختار

```
project3-advanced-minios/
├── boot/boot.asm        ← bootloader دو مرحله‌ای (nasm، 8KB flat binary)
├── kernel/
│   ├── kernel.c/.h?     ← kmain: bss-zero + init ها + پیام‌های boot
│   ├── vga.c/.h         ← درایور متن 80x25 + cursor + اعداد
│   ├── interrupts.c/.h  ← IDT + PIC remap + ISR stub ها + keyboard IRQ1
│   └── shell.c/.h       ← mini shell: help / echo / clear / mem
├── linker.ld            ← کرنل را در 0x10000 لینک می‌کند
├── Makefile             ← build کامل + ساخت image + run با QEMU
├── README.md            ← همین فایل
└── QA-NOTES.md          ← گزارش تست در محیط build فعلی
```

### نقشهٔ حافظه

| آدرس | چیست |
|---|---|
| `0x00000` | IVT (در real mode) — بعداً IDT ما |
| `0x07C00` | stage1 (جایی که BIOS boot sector را می‌گذارد) |
| `0x07E00` | stage2 |
| `0x10000` | kernel.bin + entry (kmain) |
| `0x90000` | kernel stack (رو به پایین رشد می‌کند) |
| `0xB8000` | حافظهٔ VGA text (memory-mapped display) |

### نقشهٔ disk image

| سکتور | محتوا |
|---|---|
| 0 | stage1 (510 بایت کد + امضای 0xAA55) |
| 1..16 | stage2 (پر شده به 8KB) |
| 17..48 | kernel.bin (حداکثر 16KB — Makefile چک می‌کند) |

## تئوری: boot process روی x86 چطور کار می‌کند؟

۱. **reset:** CPU در real mode (16 بیتی، سازگار با 8086) شروع می‌کند و از `0xFFFFFFF0` اجرا می‌شود → BIOS.
۲. **BIOS POST:** سخت‌افزار را می‌سنجد؛ اولین sector بوت‌able دیسک (امضای `0xAA55` در بایت‌های ۵۱۰-۵۱۱) را به `0x7C00` کپی می‌کند و به آن می‌پرد — **stage1 ما همین‌جاست**؛ فقط ۵۱۰ بایت جا داریم!
۳. **stage1:** سگمنت‌ها و stack را تنظیم می‌کند، ۱۶ سکتور بعدی (stage2) را با `int 13h` (خدمات دیسک BIOS) می‌خواند و به stage2 می‌پرد.
۴. **stage2:** کرنل را از دیسک به `0x10000` می‌خواند؛ **A20** را فعال می‌کند (خط آدرس بیستم، برای دسترسی به بیش از ۱MB — یادگاری تاریخی از 8086!)؛ **GDT** را load می‌کند؛ بیت PE در `CR0` را ست می‌کند و با یک **far jump** به protected mode می‌رود.
۵. **protected mode 32 بیتی:** سگمنت‌ها دیگر «پنجره‌های 64KB» نیستند؛ GDT ما مدل flat می‌سازد (کل ۴GB یک تکه) و selector های 0x08 (code) و 0x10 (data) تعریف می‌شوند.
۶. **kmain:** صفرکردن `.bss`، init درایورها، فعال‌سازی interrupt ها (`sti`) و رفتن به حلقهٔ رویداد shell.

### GDT چیست؟

جدول توصیف سگمنت‌ها (null + code + data). در real mode آدرس فیزیکی = `segment × 16 + offset`؛ در protected mode = تبدیل از طریق descriptor (base + limit + access/flags). مدل flat یعنی base=0 و limit=4GB — عملاً «بدون سگمنت»، که راه استاندارد OS های مدرن است. بدون GDT معتبر نمی‌توان به PM رفت (CPU در `jmp far` سگمنت را از این جدول تفسیر می‌کند).

### IDT و PIC چیست؟

- **IDT** جدول ۲۵۶ درگاه interrupt است: هر درگاه آدرس handler + selector + نوع را دارد. exception های CPU (0..31) و IRQ های سخت‌افزاری (بعد از remap: 32..47) به این درگاه‌ها می‌رسند.
- **PIC (8259)** چیپ قدیمی routing interrupt که IRQ های سخت‌افزار را به CPU می‌رساند؛ به‌طور پیش‌فرض روی 8..15 می‌گذارد که با exception ها تداخل دارد — به همین دلیل **remap** می‌کنیم به 32..47 (چهارتای ICW مشهور در `pic_remap`).
- handler ها باید با **iret** (نه ret!) تمام شوند و register ها را با `pusha/popa` حفظ کنند — الگوی stub در `interrupts.c` همین است. این دقیقاً همان‌جایی است که فصل ۱۱ آموزش «فراخوانی سیستم» را از دید کرنل نشان می‌دهد.

### VGA text mode و 0xB8000

کارت گرافیک در text mode حافظه‌اش را در `0xB8000` memory-map می‌کند: 80 ستون × 25 سطر × 2 بایت (کاراکتر + رنگ). نوشتن `VGA_MEM[row*80+col] = ch | (attr << 8)` مستقیم روی صفحه ظاهر می‌شود — بدون هیچ syscall و کتابخانه‌ای. «پرینت» ما در واقع یک pointer خام و حلقه است؛ بهترین تمرین عملی فصل ۶.

## پیش‌نیازها

```bash
# ابزار اصلی:
sudo apt install -y build-essential nasm qemu-system-x86

# بستهٔ 32-بیتی gcc (اگر cross-compiler ندارید):
sudo apt install -y gcc-multilib

# راه «استاندارد OSDev» (اختیاری اما تمیزتر): cross-compiler i686-elf
#     https://wiki.osdev.org/GCC_Cross-Compiler
```

اگر `gcc -m32` جواب نداد (بدون gcc-multilib)، در Makefile مقدار `CC` را به `i686-elf-gcc` تغییر دهید و `-m32` ها حذف می‌شوند (در کامنت Makefile نوشته شده).

## build و run (لینوکس — قابل کپی)

```bash
cd 02-projects/project3-advanced-minios

# ۱) build کامل: nasm + gcc -m32 + link + ساخت image
make
# خروجی باید این‌طور تمام شود:
#   kernel size: ~5000 bytes (max 16384)
#   image ready: os.img — run with: make run

# ۲) اجرا در QEMU (پنجرهٔ گرافیکی باز می‌شود)
make run
# یا مستقیم:
qemu-system-i386 -drive format=raw,file=os.img

# داخل mini-os (صفحه‌کلید را در پنجرهٔ QEMU بزنید):
#   mini-os> help
#   mini-os> echo hello world
#   mini-os> mem
#   mini-os> clear

# خروج از QEMU: Ctrl+Alt+G (grab) سپس بستن پنجره، یا از منوی GUI
```

نکته: کرنل به‌صورت **hard disk خام** (DL=0x80) به QEMU وصل می‌شود؛ geometry استاندارد 16 head/63 sector-per-track دارد، پس سکتورهای 17..48 داخل track 0 می‌مانند و خواندن‌های `int 13h` با یک فراخوانی انجام می‌شوند.

## توضیح بخش‌های کلیدی کد

### boot/boot.asm — خط امضا

```nasm
times 510-($-$$) db 0     ; پر کردن stage1 تا دقیقاً 510 بایت
dw 0xAA55                 ; boot signature — BIOS این را چک می‌کند
```

و پر کردن کل فایل به ۸KB (`times 8192-($-$$) db 0`) تا جای kernel از سکتور ۱۷ شروع شود — ساختار image با `dd` در Makefile به هم می‌چسبد.

### boot/boot.asm — ورود به PM

```nasm
mov eax, cr0
or  eax, 1          ; PE bit
mov cr0, eax
jmp 0x08:pm_entry   ; far jump: CS = code selector + flush prefetch
```

far jump فقط «پرش» نیست: CPU pipeline prefetchqueue را flush می‌کند و CS را با selector جدید (0x08 → دومین entry GDT) بارگذاری می‌کند — بدون آن، اجرای کد ۳۲ بیتی روی decode ۱۶ بیتی گره می‌خورد.

### kernel/vga.c — قلب درایور

```c
#define VGA_MEM ((volatile uint16_t *)0xB8000)
VGA_MEM[row_ * COLS + col_] = (uint16_t)c | ((uint16_t)attr_ << 8);
```

دو نکتهٔ C محض: cast آدرس عددی به pointer (فصل ۶ در عمل!) و `volatile` چون این «حافظه» خارج از دید کامپایلر تغییر می‌کند (سخت‌افزار) — حذف volatile یعنی اجازهٔ بهینه‌زداییِ غلط. `scroll` وقتی به سطر ۲۵ رسیدیم کل صفحه را یک سطر بالا می‌کشد — همان `memcpy`-like دستی.

`vga_update_cursor` با نوشتن در port های 0x3D4/0x3D5 مکان‌نما را جابه‌جا می‌کند — اولین نمونهٔ I/O mapping سخت‌افزار.

### kernel/interrupts.c — stub های asm

```c
#define ISR_STUB(name, cname)   __asm__ (".globl " name "\n" \
     name ":  pusha;  call " cname ";  popa;  iret\n")
```

IDT نباید مستقیم به تابع C اشاره کند: تابع C با `ret` برمی‌گردد اما interrupt باید با `iret` (که EFLAGS/CS/EIP را از stack برمی‌دارد) تمام شود. stub ها با `pusha/popa` همهٔ register ها را هم حفظ می‌کنند. این الگو با «top-level asm» در خود C نوشته شده تا کل کرنل بدون فایل اسمبلی جدا کامپایل شود.

`pic_remap` چهار ICW معروف را می‌نویسد و بعد فقط IRQ1 (صفحه‌کلید) و IRQ2 (cascade) را باز می‌گذارد. `irq1_c` scancode را از port `0x60` می‌خواند، با جدول `sc_ascii` به کاراکتر می‌رساند و به shell می‌دهد؛ در پایان EOI (0x20 به PIC) می‌فرستد — بدون EOI، PIC دیگر هیچ interrupt دیگری نمی‌فرستد (باگ کلاسیک bare metal!).

### kernel/kernel.c — کاری که crt0 می‌کند

```c
extern uint32_t __bss_start[], __bss_end[];
for (uint32_t *p = __bss_start; p < __bss_end; p++) *p = 0;
```

bootloader فقط فایل binary را کپی می‌کند؛ بخش `.bss` (متغیرهای صفرمقدار) در فایل نیست و RAM آن‌جا زباله دارد. در برنامه‌های عادی `crt0` این را صفر می‌کند؛ اینجا خودمان — اولین درس «زیر runtime چه خبر است».

### linker.ld — قرار دادن kmain در 0x10000

`ENTRY(kmain)` + `. = 0x10000` باعث می‌شود `kmain` دقیقاً در ابتدای خروجی (آدرس 0x10000) قرار گیرد — همان آدرسی که boot از آن `call` می‌زند. `objcopy -O binary` ELF را به flat binary خالص تبدیل می‌کند.

## عیب‌یابی (Troubleshooting)

| علامت | علت محتمل | راه‌حل |
|---|---|---|
| صفحه سیاه، هیچ پیامی | امضای 0xAA55 خراب / image ساخته نشده | `make clean && make`؛ `hexdump -C os.img \| tail -2` باید `55 aa` نشان دهد |
| پیام `DISK ERROR` | image به‌صورت floppy وصل شده (DL=0x80) | با `-drive format=raw,file=os.img` اجرا کنید (نه `-fda`) |
| `[stage2] loading kernel...` و توقف | kernel بزرگ‌تر از 16KB | Makefile چک می‌کند؛ کد را کوچک کنید (پیام‌های کمتر، `-Os`) |
| keyboard جواب نمی‌دهد | EOI فراموش شده / mask غلط | `irq1_c` باید EOI بفرستد؛ mask PIC1 باید `~0x02` باشد |
| کرش بعد از ورود PM | GDT/IDT غلط یا `cli` نمانده | با QEMU debug: `qemu-system-i386 ... -d int -no-reboot` و لاگ exception ها |
| triple fault (ری‌بوت بی‌پایان) | exception در exception | `-d int` ببینید کدام vector؛ اغلب #GP از GDT/selector غلط |
| `gcc: error: unrecognized command-line option '-m32'` | gcc-multilib نصب نیست | `sudo apt install gcc-multilib` یا CC=i686-elf-gcc |
| `nasm: command not found` | — | `sudo apt install nasm` |

ابزارهای دیباگ QEMU که حتماً امتحان کنید:

```bash
qemu-system-i386 -drive format=raw,file=os.img -d int -no-reboot 2>int.log  # هر interrupt/exception
qemu-system-i386 -drive format=raw,file=os.img -s -S &   # wait for gdb
gdb kernel.elf -ex 'target remote :1234' -ex 'break kmain' -ex 'continue'
```

## تمرین‌های گسترش

1. **دستور `regs`:** یک دستور shell اضافه کنید که با `mov eax, cr0` و inline asm مقدار CR0/CR2/CR3 را hex چاپ کند (صفحه‌بندی خاموش است — چرا؟).
2. **PIT timer (IRQ0):** PIC را برای IRQ0 باز کنید، handler با شمارندهٔ tick بنویسید و دستور `uptime` را واقعی کنید (عدد tick).
3. **Shift و حروف بزرگ:** جدول scancode دوم (با shift) اضافه کنید — state کیبورد را در یک static در shell نگه دارید.
4. **exception demo:** دستور `divide 0` به shell اضافه کنید که تقسیم بر صفر انجام دهد تا #DE handler را زنده ببینید.
5. **رنگ خط فرمان:** در `echo` پشتیبانی از رنگ (`--red`, `--green`) اضافه کنید — کار با attribute بایت VGA.
6. **حافظهٔ آزاد:** شمارش RAM با BIOS int 15h E820 در stage2 و پاس‌دادن به کرنل — جدول memory map واقعی.
7. **صفحه‌بندی (paging):** CR3 + page directory identity-map — قدم بعدی استاندارد بعد از GDT/IDT در OSDev.
8. **فرمان history:** آرایهٔ ۱۰ دستور آخر با کلید Arrow-Up (scancode 0x48) — string handling بدون libc.

## منابع

- OSDev Wiki — «Babbling about a bootloader», «GDT Tutorial», «IDT», «8259 PIC»
- کتاب «The Indispensable PC Hardware Updater» یا منابع معادل دربارهٔ 8259/VGA
- متن کامل بحث: در بستهٔ آموزشی، فصل‌های ۱۰ و ۱۱ آموزش اصلی را دوباره بخوانید.
