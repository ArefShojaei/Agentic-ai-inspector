# پروژهٔ ۳ — «rustos»: هستهٔ سیستم‌عامل آموزشی با no_std 🦀

سخت‌ترین و جذاب‌ترین پروژهٔ بسته: یک هستهٔ (kernel) واقعی برای x86_64 که **بدون هیچ کتابخانهٔ استاندارد** (no_std) نوشته شده و از روی bootloader مستقیماً روی سخت‌افزار (یا QEMU) بوت می‌شود. VGA می‌نویسد، وقفه (interrupt) می‌گیرد، کیبورد می‌خواند و panic هندل دارد — همه فقط با `core` و unsafeِ کنترل‌شده.

> این پروژه الهام‌گرفته از [Writing an OS in Rust](https://os.phil-opp.com/) (blog_os) است ولی همهٔ کد (Volatile، Lazy، Spinlock، IDT، PIC remap، درایور کیبورد) از صفر و خودنویس است — فقط `bootloader` وابستگی خارجی است.

---

## معرفی

«rustos» نشان می‌دهد Rust چرا زبان اولِ نسل جدید سیستم‌عامل‌هاست (Linux/Rust for Linux، Redox، Windows kernel components):

- **تضمین ایمنی حافظه بدون سیستم‌عامل**: همان borrow checker که در user-space خطاها را می‌گیرد، در kernel هم هست — با این تفاوت که اینجا حتی `std` نداریم؛ نه heap، نه thread، نه file. فقط `core` (قسمت بدون-OS کتابخانهٔ استاندارد).
- **unsafe کنترل‌شده**: هر بلوک `unsafe` در کد ما یک SAFETY comment دارد که دقیقاً می‌گوید چرا این عمل درست است — الگویی که کدهای production-grade Rust دارند.
- **سمت سخت‌افزار را با چشم ببینید**: نوشتن در آدرس فیزیکی `0xB8000` یعنی «چاپ روی صفحه»؛ خواندن port `0x60` یعنی «دریافت کلید کیبورد». mmio و port I/O بدون هیچ لایهٔ واسط.

خروجی نهایی یک فایل بوت‌شدنی است: `bootimage-rustos.bin` — یک disk image که BIOS آن را بوت می‌کند.

---

## تئوری

### ۱) فرایند boot در x86_64 (چه اتفاقی می‌افتد تا کد Rust ما اجرا شود؟)

```text
[BIOS/UEFI]
   │  آدرس 0xFFFF0 را اجرا می‌کند؛ سخت‌افزار را POST می‌کند،
   │  اولین sector بوت (512 بایت، MBR) را از دیسک می‌خواند → 0x7C00
   ▼
[bootloader — کد Rust کامپایل‌شده برای bare metal]
   │  ۱. حالت 16-bit real mode → 32-bit protected mode → 64-bit long mode
   │  ۲. صفحه‌بندی (identity mapping) را روشن می‌کند (لازم برای long mode)
   │  ۳. فایل هستهٔ ELF (rustos) را از داخل image بارگذاری می‌کند
   │  ۴. memory map سخت‌افزار و آدرس بافر VGA را در ساختار BootInfo می‌گذارد
   │  ۵. register RIP را روی `_start` می‌گذارد — کنترل به هستهٔ ما!
   ▼
[_start در src/main.rs]  ← از اینجا به بعد کد شماست
   │  println! → VGA / serial، init IDT+PIC، حلقهٔ hlt
   ▼
[هستهٔ rustos در حال اجرا]
```

نکته: bootloader (نسخهٔ 0.9) خودش هم Rust است و از BIOS بوت می‌شود (legacy boot). کل زنجیره از MBR تا uptime counter، Rust است.

### ۲) VGA text buffer — آدرس جادویی 0xB8000

در حالت متن VGA (mode 3)، کارت گرافیک یک بافر 80×25 را در **آدرس فیزیکی 0xB8000** به حافظهٔ اصلی map می‌کند (memory-mapped I/O):

```text
هر سلول = 2 بایت:
┌─────────────┬──────────────────────────────────────┐
│ ASCII (1B)  │ attribute (1B)                       │
└─────────────┴──────────────────────────────────────┘
attribute = [ bg (3bit) | blink (1bit) | fg (4bit) ]
```

پس «چاپ یک کاراکتر در ستون x و ردیف y» فقط یک `write_volatile` در `0xB8000 + 2*(y*80 + x)` است — بدون syscall، بدون درایور. همین سادگی است که OS آموزشی را ممکن می‌کند.

### ۳) no_std یعنی چه؟

`#![no_std]` یعنی فقط `core` لینک می‌شود:

| حذف می‌شود | چرا |
|---|---|
| `std::vec::Vec`، `String` | heap و allocator لازم دارند؛ kernel هنوز allocator ندارد |
| `std::thread` | scheduler نداریم — فقط وقفه‌ها |
| `std::fs`، `std::net` | syscall لازم دارند؛ OS خودش هست! |
| `println!` استاندارد | stdout یعنی fd و syscall — خودمان با VGA بازنویسی‌اش می‌کنیم |
| panic با unwind | `panic = "abort"` — در kernel پشتهٔ unwind نداریم |

چیزهایی که می‌مانند: **کل الگوریتم‌ها و iteratorها و Result و closureها و AtomicBool** — کل فلسفهٔ Rust بدون یک سطر سیستم‌عامل.

### ۴) ABI وقفه: `extern "x86-interrupt"`

هندلر وقفه مثل تابع معمولی نیست: CPU رجیسترها و یک قاب stack روی پشته می‌گذارد و برگشت با `iretq` است (نه `ret`). نبوغ Rust: ABI پایدار `x86-interrupt` (از 1.33) همهٔ این را به کامپایلر می‌سپارد — هندلر بدون حتی یک سطر asm پیکربندی می‌شود.

### ۵) volatile و static mut — چرا کد «ساده» جواب نمی‌دهد

- اگر مستقیم در `0xB8000` بنویسیم، LLVM فکر می‌کند کسی این حافظه را نمی‌بیند و نوشتن را **حذف می‌کند** (DCE). راه‌حل: `read_volatile`/`write_volatile` — اینجا با wrapper خودنویس `Volatile<T>`.
- `static mut` در تک‌هستهٔ init قابل قبول است ولی Rust هشدار می‌دهد؛ راه درست‌تر: `Lazy<Spinlock<T>>` — خودنویس، با CAS و Release/Acquire.

---

## معماری و فایل‌ها

```text
project3-advanced-rustos/
├── Cargo.toml          ← وابستگی واحد: bootloader 0.9 ؛ panic=abort
├── Cargo.lock          ← قفل نسخه‌ها (چون وابستگی خارجی داریم — نگه می‌داریم)
├── rust-toolchain.toml← nightly (برای build-std و abi_x86_interrupt)
├── .cargo/config.toml ← target: x86_64-unknown-none + build-std
└── src/
    ├── main.rs         ← نقطهٔ ورود `_start` + panic_handler + حلقهٔ hlt
    ├── vga.rs          ← درایور بافر متن 0xB8000 + println! + Volatile
    ├── serial.rs       ← UART 16550 (COM1: 0x3F8) + outb/inb + serial_println!
    ├── interrupts.rs   ← IDT خودنویس + PIC remap + PIT 1000Hz + هندلرها
    ├── keyboard.rs     ← scancode → کاراکتر (Set 1 + Shift)
    ├── lazy.rs         ← Lazy خودنویس (جایگزین once_cell/lazy_static)
    └── spin.rs         ← Spinlock خودنویس (جایگزین crate spin)
```

جریان init: `serial/VGA (Lazy)` → `IDT + lidt` → `PIC remap + PIT 1000Hz` → `sti` → `int3` (تست برگشتپذیر) → حلقهٔ `hlt` با گزارش هر ۱۰ ثانیه + echo کیبورد.

---

## پیش‌نیازها

| ابزار | چرا | نصب |
|---|---|---|
| rustup + nightly | `build-std` و feature `abi_x86_interrupt` | `rustup toolchain install nightly` |
| کامپوننت `rust-src` | بازسازی `core` برای target بدون-OS | `rustup component add rust-src --toolchain nightly` |
| `cargo-bootimage` | ساخت disk image بوت‌شدنی | `cargo install bootimage` |
| QEMU (`qemu-system-x86_64`) | اجرای امن image بدون ری‌بوت واقعی | `sudo apt install qemu-system-x86` (در این sandbox موجود نیست — پایین را ببینید) |
| ld/lld (gcc binutils) | لینک ELF هسته | همراه toolchain rust |

توجه: cargo خودش lld/ld را صدا می‌زند؛ به‌جز موارد بالا هیچ crate یا ابزار دیگری لازم نیست.

---

## build و run — گام‌به‌گام (لینوکس)

```bash
cd project3-advanced-rustos

# ۰) (یک‌بار برای همیشه) — اگر ندارید:
rustup toolchain install nightly
rustup component add rust-src --toolchain nightly
cargo install bootimage        # خودِ cargo bootimage را نصب می‌کند

# ۱) بیلد هسته (target x86_64-unknown-none با build-std):
cargo build                    # rust-toolchain.toml خودش nightly را انتخاب می‌کند

# ۲) ساخت image بوت‌شدنی — خروجی در target/x86_64-unknown-none/debug/ :
cargo bootimage
# → target/x86_64-unknown-none/debug/bootimage-rustos.bin   (DOS/MBR boot sector)

# ۳) اجرا در QEMU (با سریال روی ترمینال — خروجی دیباگ را اینجا ببینید):
qemu-system-x86_64 -drive format=raw,file=target/x86_64-unknown-none/debug/bootimage-rustos.bin \
                   -serial stdio -display none
# خروج از QEMU: Ctrl-A سپس X

# ۴) بیلد بهینه:
cargo bootimage --release
# → target/x86_64-unknown-none/release/bootimage-rustos.bin
```

اگر QEMU نصب نیست، همان فایل `.bin` را می‌توان با Ventoy/DD روی USB نوشت و روی یک ماشین واقعی (legacy boot) اجرا کرد — یا در cloud با `-display curses` روی ترمینال.

**تست بدون QEMU:** می‌توانید با `readelf`/`objdump` روی `target/x86_64-unknown-none/debug/rustos` بررسی کنید ELF استاتیکِ entry `_start` است — نشانهٔ سالم بودن لینک.

---

## توضیح کدهای کلیدی

### ۱) نقطهٔ ورود و panic (src/main.rs)

```rust
#[no_mangle]
pub extern "C" fn _start(boot_info: &'static bootloader::BootInfo) -> ! {
    serial_println!("rustos v{} booting…", env!("CARGO_PKG_VERSION"));
    interrupts::init();          // IDT + PIC + PIT + sti
    interrupts::trigger_breakpoint();  // تست: int3 → هندلر → برگشت!
    loop { hlt; چک uptime; }     // خواب تا وقفهٔ بعدی
}

#[panic_handler]
fn panic(info: &PanicInfo) -> ! {
    serial_println!("[PANIC] {}", info);   // اول سریال (قابل دیباگ)
    println!("[PANIC] {}", info);          // بعد VGA
    loop { /* hlt */ }
}
```

- `hlt` (نه `loop {}` خالی) پردازنده را خواب می‌کند — کد یک سیستم‌عاملِ مؤدب است: بدون کار، انرژی مصرف نمی‌کند.
- `int3` عمدی است: ثابت می‌کند exception رفت-وبرگشتی درست کار می‌کند (fault handler بدون crash برگردد).

### ۲) ماکروهای چاپ (src/vga.rs)

```rust
pub static WRITER: Lazy<Spinlock<Writer>> = Lazy::new(|| {
    let buffer = unsafe { &mut *(0xB8000 as *mut _) };  // SAFETY: mmio VGA
    /* پاک‌کردن صفحه */ Spinlock::new(Writer { /* ... */ buffer })
});

#[macro_export]
macro_rules! println {
    ($fmt:expr, $($arg:tt)*) => ($crate::print!(concat!($fmt, "\n"), $($arg)*));
}
```

`Lazy` چون static نمی‌تواند مقداردهی runtime داشته باشد؛ `Spinlock` چون از وقفهٔ کیبورد هم `println!` صدا می‌شود و باید دیده‌نشده نماند. ترکیب = دقیقاً کاری که `lazy_static`+`spin` در blog_os می‌کنند — اینجا دستی و آموزشی.

### ۳) IDT خودنویس (src/interrupts.rs)

```rust
static mut IDT: [IdtEntry; 256] = [IdtEntry::empty(); 256];  // فقط در init

fn set_handler(&mut self, handler: extern "x86-interrupt" fn(&InterruptStackFrame)) {
    let addr = handler as usize;
    self.offset_low  = addr as u16;          // بیت ۰..۱۵
    self.offset_mid  = (addr >> 16) as u16;  // بیت ۱۶..۳۱
    self.offset_high = (addr >> 32) as u32;  // بیت ۳۲..۶۳
    self.selector = 0x08;   // GDT entry کدِ ring0 (تنظیم bootloader)
    self.type_attr = 0x8E;  // present | interrupt gate DPL=0
}
// سپس: lidt، remap PIC (ICW1..4)، PIT=1000Hz، unmask IRQ0/IRQ1، sti
```

PIC remap لازم است چون PIC به‌طور پیش‌فرض IRQها را روی 8..15 می‌فرستد که با exceptionهای CPU (مثل #PF صفحه ۱۴!) تداخل دارد — یک باگ کلاسیک که بدون remap کل سیستم را قفل می‌کند.

### ۴) درایور کیبورد (src/keyboard.rs + interrupts.rs)

```rust
extern "x86-interrupt" fn keyboard_handler(_: &InterruptStackFrame) {
    let scancode = unsafe { inb(0x60) };        // داده از PS/2 controller
    crate::keyboard::handle_scancode(scancode);
    unsafe { crate::serial::outb(0x20, 0x20) }; // EOI به PIC — وگرنه IRQ بعدی نمی‌آید!
}
```

جدول `map_plain`/`map_shift` scancodeهای Set 1 را به ASCII ترجمه می‌کند؛ بیت ۷ = رهاشدن کلید (برای Shift state).

### ۵) Serial — چرا وقتی VGA داریم؟

خروجی VGA را فقط «کاربر جلوی ماشین» می‌بیند؛ `qemu -serial stdio` خروجی را به ترمینال می‌آورد — دیباگ بدون پنجره. UART 16550 با polling ساده‌ترین دستگاه واقعی برای شروع port I/O است: `out dx, al` / `in al, dx`.

---

## تمرین‌های گسترش (۵+)

هر تمرین مفهومی آموزشی دارد؛ به‌ترتیب سفارش، سختی صعودی است.

1. **GDT و سگمنت‌های خودتان**: الان از GDT پیش‌فرضِ bootloader استفاده می‌کنیم (selector 0x08). یک GDT با entry کد/دیتا TSS بسازید، `lgdt` بزنید و selectorهای IDT را به GDT خودتان وصل کنید. *(مفهوم: repr(packed)، structهای جدول سخت‌افزاری)*
2. **صفحه‌بندی (paging) و استثنای #PF**: هندلر vector 14 (page fault) بنویسید که CR2 (آدرس خطاخورده) را با `mov rax, cr2` بخواند و چاپ کند؛ بعد عمداً به آدرس unmapped دست بزنید. *(مفهوم: unsafe، mmio رجیستر CPU)*
3. **بافر حلقه‌ای کیبورد**: به‌جای چاپ فوری در هندلر وقفه، scancodeها را در یک `RingBuffer` (heap-free، آرایهٔ حلقوی + AtomicUsize) بگذارید و حلقهٔ اصلی مصرف کند — جداسازی top-half/bottom-half. *(مفهوم: Atomics، طراحی بدون heap)*
4. **کلیدهای Ctrl/Alt/Arrow + echo خطی**: state machine کیبورد را گسترش دهید تا یک خط ویرایش‌پذیر (با ← → و Ctrl-U) داشته باشید؛ `Writer::backspace` از قبل هست. *(مفهوم: state machine در Rust — بدون ارث‌بری!)*
5. **Allocator ساده (bump allocator)**: با `#[global_allocator]` و GlobalAlloc، `alloc::vec::Vec` را به kernel بیاورید — `#![no_std]` ولی با heap. سپس `Vec<ScancodeEvent>` در تمرین ۳. *(مفهوم: unsafe impl GlobalAlloc، Send/Sync)*
6. **APIC مدرن به‌جای PIC**: LAPIC تایمر با MSI، IOAPIC برای کیبورد — شروع زندگی بدون 8259. *(مفهوم: mmio با volatile، MADT parsing از BootInfo)*
7. **چند وظیفه‌ای همکارانه (cooperative multitasking)**: با asm برای switch پشته (تغییر rsp و ذخیرهٔ رجیسترها) دو «task» بسازید که نوبتی اجرا شوند. *(مفهوم: تضمین‌های borrow وقتی پشته جابه‌جا می‌شود!)*

---

## تست و وضعیت QA

- **بیلد**: `cargo build` با nightly ✅ (بدون error؛ فقط هشدار future-incompat مربوط به std خود rustc — بی‌ربط به کد ما)
- **image**: `cargo bootimage` → `target/x86_64-unknown-none/debug/bootimage-rustos.bin` (DOS/MBR boot sector، ~۲۰۷KB) ✅
- **اجرا در QEMU**: در این محیط sandbox نصب نیست (`qemu-system-x86_64` موجود نبود) — با دستور بخش build/run خودتان اجرا کنید؛ خروجی مورد انتظار: بنر boot، شمارش usable regions، `[exception] breakpoint`، و خطوط uptime هر ۱۰ ثانیه + echo کلیدها.
- نکته: چون target داخلی `x86_64-unknown-none` است، مسیر خروجی image همان `target/x86_64-unknown-none/debug/` است (نه `target/x86_64-rustos/`).

## اعتبار/محدودیت‌های شناخته‌شده

- فارسی در VGA text mode نمایش داده نمی‌شود (پشتیبانی BIOS از CP437 فقط) — متن‌های غیر ASCII به «■» چاپ می‌شوند؛ خروجی فارسی فقط از طریق serial (UTF-8) ممکن است.
- `static mut IDT/SHIFT` فقط چون init تک‌هسته و پیش از وقفه‌ها است مجازند؛ با چند-هسته باید تبدیل به `Spinlock<[IdtEntry; 256]>` شوند.
- تقسیم‌بر‌صفر عمداً هندلر «غیر-کشنده» دارد؛ اجرای واقعی تقسیم بر صفر باعث loop بی‌نهایت exception می‌شود (exception 0 fault-repeat رفتار CPU است) — یک تمرین خوب برای هندلر کشنده.
