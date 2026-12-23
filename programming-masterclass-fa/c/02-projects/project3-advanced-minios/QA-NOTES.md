# QA-NOTES — گزارش تست پروژهٔ minios

تاریخ: محیط build این بسته — Debian, gcc 14.2.0, GNU make 4.3, ld 2.44.

## چه چیزهایی تست شد (با موفقیت)

1. **کامپایل همهٔ فایل‌های کرنل C با همان فلگ‌های Makefile:**
   ```bash
   gcc -m32 -ffreestanding -fno-pic -nostdlib -fno-stack-protector -fno-builtin \
       -Wall -Wextra -O2 -std=c11 -c kernel/vga.c kernel/interrupts.c \
       kernel/shell.c kernel/kernel.c
   ```
   نتیجه: هر ۴ فایل **بدون هیچ error/warning** کامپایل شدند (`-m32 -ffreestanding -nostdlib` در این محیط کار می‌کند).

2. **لینک کامل کرنل با linker script:**
   ```bash
   gcc -m32 -nostdlib -no-pie -T linker.ld kernel.o vga.o interrupts.o shell.o \
       -o kernel.elf
   objcopy -O binary kernel.elf kernel.bin
   ```
   نتیجه:
   - `kernel.elf` ساخته شد (فقط دو warning بی‌خطر: `LOAD segment with RWX permissions` و `build-id discarded` — هر دو طبیعی برای کرنل freestanding).
   - `nm` تأیید کرد: `kmain` **دقیقاً در 0x10000** (شروع .text) — همان آدرسی که bootloader به آن `call` می‌زند.
   - `__bss_start = 0x11580`، `__bss_end = 0x11e29` — کد صفرکردن bss در kmain به این نمادها وصل شد.
   - `kernel.bin` = **~۵۰۰۰ بایت** — کاملاً زیر سقف ۱۶KB (۳۲ سکتور).

3. **صحت ISR stub ها با disassembly:**
   ```
   00010770 <irq1_stub>:
     10770: 60        pusha
     10771: e8 …      call  irq1_c
     10776: 61        popa
     10777: cf        iret
   ```
   یعنی الگوی pusha/call/popa/iret (الزامی برای بازگشت صحیح از interrupt) درست تولید شد.

## چه چیزهایی در این محیط قابل تست نبود (و چرا)

- **`nasm` نصب نیست** → `boot/boot.asm` به `boot.bin` تبدیل نشد و در نتیجه image نهایی (`os.img`) ساخته نشد.
- **`qemu-system-i386` نصب نیست** → boot و اجرای کرنل در ماشین مجازی تست نشد.

## راه build/run استاندارد (روی ماشین کامل)

```bash
sudo apt install -y build-essential gcc-multilib nasm qemu-system-x86
cd 02-projects/project3-advanced-minios
make          # nasm → boot.bin, gcc -m32 → kernel, ld → 0x10000, dd → os.img
make run      # qemu-system-i386 -drive format=raw,file=os.img
```

اگر ترجیح می‌دهید از cross-compiler استاندارد OSDev استفاده کنید:

```bash
# ساخت i686-elf-gcc طبق https://wiki.osdev.org/GCC_Cross-Compiler
# سپس در Makefile:
#   CC = i686-elf-gcc
#   (و حذف -m32 از CFLAGS/LDFLAGS — فلگ‌های freestanding/fno-pic/nostdlib می‌مانند)
```

## مرور دستیِ boot.asm (چون assemble نشد)

نکات کلیدی که در بازبینی خط‌به‌خط بررسی شد:

- `times 510-($-$$) db 0` + `dw 0xAA55` — امضای boot sector در جای درست.
- کل فایل با `times 8192-($-$$) db 0` به ۱۶ سکتور رسیده و kernel با `dd seek=16` از سکتور ۱۷ شروع می‌شود — سازگار با `cl=17` در خواندن کرنل.
- خواندن‌ها با DL=0x80 (hard disk خام) انجام می‌شوند؛ باید با `-drive format=raw,file=os.img` اجرا شود (نه `-fda`) تا geometry ای‌دی‌دی (63 سکتور/track) معتبر باشد و سکتورهای ۲..۴۸ هم داخل track 0 بمانند.
- چون stage1 و stage2 یک فایل با `[ORG 0x7C00]` هستند، label ها (مثل `print_bios` و GDT) آدرس‌های سازگار با بارگذاری در 0x7C00/0x7E00 دارند.
- ورود به PM: `lgdt` → بیت PE → `jmp 0x08:pm_entry` (far jump برای flush و بارگذاری CS).
- در PM: همهٔ data segment ها = 0x10، `esp=0x90000`، سپس `call 0x10000` (kmain).

ریسک باقی‌مانده (غیرقابل تست در این محیط): رفتار واقعی `int 13h` روی image خام و ترتیب پیام‌های BIOS — اگر `DISK ERROR` دیدید، بخش «عیب‌یابی» README را ببینید (اتصال image به‌صورت floppy اشتباه رایج است).
