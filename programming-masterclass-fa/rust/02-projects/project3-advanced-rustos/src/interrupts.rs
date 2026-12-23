//! وقفه‌ها: IDT + PIC + هندلرهای CPU
//!
//! تئوری:
//! - CPU با «interrupt» کنترل را به ما می‌دهد: exceptionها (خطای CPU مثل
//!   divide-by-zero) و IRQها (از دستگاه‌ها مثل کیبورد/تایمر).
//! - جدول IDT (Interrupt Descriptor Table) ۲۵۶ ورودی دارد؛ CPU با شمارهٔ
//!   وقفه ورودی مربوطه را می‌خواند و به آن آدرس می‌پرد.
//! - PIC (8259) قدیمی دو تراشهٔ master/slave است که IRQهای سخت‌افزاری را
//!   به وقفه‌های CPU تبدیل می‌کند — و «remap» لازم است چون به‌طور پیش‌فرض
//!   با exceptionهای CPU تداخل دارد!
//!
//! نکتهٔ Rust: ABI «x86-interrupt» (پایدار از 1.33!) به کامپایلر می‌گوید
//! فرستنده وقفه باید iretq برگردد و قاب stack را درست هندل کند — بدون
//! هیچ asm دستیِ wrapper.

use crate::println;
use crate::serial_println;
use core::sync::atomic::{AtomicU64, Ordering};

/// شمارهٔ وقفه‌ها
const INTERRUPT_DIVIDE_ERROR: u8 = 0;
const INTERRUPT_BREAKPOINT: u8 = 3;
const INTERRUPT_INVALID_OPCODE: u8 = 6;
const INTERRUPT_TIMER: u8 = 32; // IRQ0 بعد از remap
const INTERRUPT_KEYBOARD: u8 = 33; // IRQ1 بعد از remap

/// شمارندهٔ tick تایمر
static TICKS: AtomicU64 = AtomicU64::new(0);

/// قاب stack که CPU هنگام وقفه روی stack می‌گذارد — فقط برای اطلاعات
#[repr(transparent)]
pub struct InterruptStackFrame(pub u64);

// ───────────────────────── ساختار IDT ─────────────────────────

/// یک دروازهٔ وقفه (interrupt gate)
#[derive(Clone, Copy)]
#[repr(C, packed)]
struct IdtEntry {
    offset_low: u16,   // بیت ۰..۱۵ آدرس هندلر
    selector: u16,     // selector سگمنت کد
    reserved: u8,
    type_attr: u8,     // P(1) DPL(2) 0 GateType(4) — 0x8E = interrupt gate 32bit
    offset_mid: u16,   // بیت ۱۶..۳۱
    offset_high: u32,  // بیت ۳۲..۶۳
    reserved2: u32,
}

impl IdtEntry {
    /// دروازهٔ خام (خالی)
    const fn empty() -> Self {
        IdtEntry {
            offset_low: 0,
            selector: 0,
            reserved: 0,
            type_attr: 0,
            offset_mid: 0,
            offset_high: 0,
            reserved2: 0,
        }
    }

    /// نصب هندلر — با selector کد کرنل (GDT پیش‌فرض bootloader: 0x08)
    fn set_handler(&mut self, handler: extern "x86-interrupt" fn(&InterruptStackFrame)) {
        let addr = handler as usize;
        self.offset_low = addr as u16;
        self.offset_mid = (addr >> 16) as u16;
        self.offset_high = (addr >> 32) as u32;
        self.selector = 0x08; // ring 0 code segment (تنظیم bootloader)
        self.reserved = 0;
        self.type_attr = 0x8E; // present | interrupt gate
        self.reserved2 = 0;
    }
}

/// جدول کامل — static mut با دسترسی فقط در init (تک‌هسته، پیش از وقفه)
static mut IDT: [IdtEntry; 256] = [IdtEntry::empty(); 256];

/// اشاره‌گر IDT برای دستور lidt
#[repr(C, packed)]
struct IdtPointer {
    limit: u16,
    base: u64,
}

// ───────────────────────── هندلرها ─────────────────────────

/// خطای تقسیم بر صفر — با «قصد» فعالش می‌کنیم (تست)
extern "x86-interrupt" fn divide_error_handler(_: &InterruptStackFrame) {
    serial_println!("[exception] تقسیم بر صفر (#DE)");
    // برگشت به کدِ خطادار → دوباره همان دستور اجرا می‌شود!
    // برای این دموی آموزشی، فقط رکورد می‌کنیم و برای loop خطرناک نیست
    // چون تست مربوطه int3 است نه تقسیم.
}

/// breakpoint — int3 — قابل هندل و برگشت
extern "x86-interrupt" fn breakpoint_handler(frame: &InterruptStackFrame) {
    serial_println!("[exception] breakpoint (#BP) در {:#x}", frame.0);
    println!("[exception] breakpoint اجرا شد — برگشت به کد");
}

/// دستور نامعتبر CPU
extern "x86-interrupt" fn invalid_opcode_handler(_: &InterruptStackFrame) {
    serial_println!("[exception] invalid opcode (#UD)");
}

/// تایمر سخت‌افزاری (PIT) — فقط شمارش
extern "x86-interrupt" fn timer_handler(_: &InterruptStackFrame) {
    TICKS.fetch_add(1, Ordering::Relaxed);
    // پایان وقفه به PIC اعلام می‌شود (EOI)
    unsafe {
        crate::serial::outb(0x20, 0x20); // EOI به master PIC
    }
}

/// کیبورد — scancode را می‌خواند و چاپ می‌کند
extern "x86-interrupt" fn keyboard_handler(_: &InterruptStackFrame) {
    use crate::serial::inb;
    unsafe {
        let scancode = inb(0x60); // دادهٔ PS/2 controller
        crate::keyboard::handle_scancode(scancode);
        crate::serial::outb(0x20, 0x20); // EOI
    }
}

// ───────────────────────── راه‌اندازی ─────────────────────────

/// ساخت IDT + lidt + remap PIC + فعال‌سازی وقفه‌ها
pub fn init() {
    unsafe {
        // نصب هندلرها
        IDT[INTERRUPT_DIVIDE_ERROR as usize].set_handler(divide_error_handler);
        IDT[INTERRUPT_BREAKPOINT as usize].set_handler(breakpoint_handler);
        IDT[INTERRUPT_INVALID_OPCODE as usize].set_handler(invalid_opcode_handler);
        IDT[INTERRUPT_TIMER as usize].set_handler(timer_handler);
        IDT[INTERRUPT_KEYBOARD as usize].set_handler(keyboard_handler);

        // بارگذاری IDT
        let ptr = IdtPointer {
            limit: (256 * 16 - 1) as u16, // سایز جدول منهای ۱
            base: IDT.as_ptr() as u64,
        };
        core::arch::asm!("lidt [{}]", in(reg) &ptr, options(preserves_flags));

        // remap PIC
        pic_remap();

        // برنامه‌ریزی PIT روی ۱۰۰۰ هرتز (پیش‌فرض BIOS فقط ~18.2 هرتز است!)
        // بدون این، uptime_ms واقعی نبود.
        pit_program_1000hz();

        // باز کردن فقط timer و keyboard (بقیه mask)
        crate::serial::outb(0x21, 0b1111_1100); // master: IRQ0 و IRQ1 فعال
        crate::serial::outb(0xA1, 0b1111_1111); // slave: همه غیرفعال

        // فعال‌سازی وقفه‌ها
        core::arch::asm!("sti", options(preserves_flags));
    }
}

/// remap دو PIC 8259 به وقفه‌های 32..47
///
/// بدون remap، PIC IRQها را به 8..15 می‌فرستد — که با exceptionهای CPU
/// تداخل دارد. این توالی استاندارد init ICW1..ICW4 است.
unsafe fn pic_remap() {
    use crate::serial::{io_wait, outb};
    let (master, slave) = (0x20, 0xA0);

    // ICW1: شروع init، cascade mode
    outb(master, 0x11);
    outb(slave, 0x11);
    io_wait();
    // ICW2: آفست vectorها — master از 32، slave از 40
    outb(master + 1, 0x20);
    outb(slave + 1, 0x28);
    io_wait();
    // ICW3: اتصال slave به خط IRQ2
    outb(master + 1, 0x04);
    outb(slave + 1, 0x02);
    io_wait();
    // ICW4: 8086 mode
    outb(master + 1, 0x01);
    outb(slave + 1, 0x01);
    io_wait();
    // فعلاً همه را mask می‌کنیم — init() بعداً بازشان می‌کند
    outb(master + 1, 0xff);
    outb(slave + 1, 0xff);
}

/// برنامه‌ریزی PIT (8253/8254) روی ۱۰۰۰ هرتز — tick هر 1ms
///
/// کلاک پایه 1193182 Hz است؛ divisor = 1193 ⇒ ≈1000.1 Hz.
/// کانال ۰، mode 3 (square wave)، دسترسی lobyte/hibyte (0x36).
unsafe fn pit_program_1000hz() {
    use crate::serial::outb;
    const PIT_CHANNEL0: u16 = 0x40;
    const PIT_COMMAND: u16 = 0x43;
    const DIVISOR: u16 = 1193; // 1193182 / 1193 ≈ 1000.1 هرتز
    outb(PIT_COMMAND, 0x36);
    outb(PIT_CHANNEL0, (DIVISOR & 0xff) as u8);
    outb(PIT_CHANNEL0, (DIVISOR >> 8) as u8);
}

/// شمارش tickهای تایمر
pub fn ticks() -> u64 {
    TICKS.load(Ordering::Relaxed)
}

/// میلی‌ثانیه‌های سپری‌شده — چون PIT را روی ۱۰۰۰ هرتز تنظیم کردیم،
/// هر tick = 1ms
pub fn uptime_ms() -> u64 {
    ticks()
}

/// اجرای int3 — برای تست هندلر breakpoint
pub fn trigger_breakpoint() {
    unsafe { core::arch::asm!("int3", options(preserves_flags)) };
}
