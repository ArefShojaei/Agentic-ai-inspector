//! درایور سریال (UART 16550) — خروجی روی COM1
//!
//! چرا سریال وقتی VGA داریم؟ چون دیباگ QEMU راحت‌تر است: `qemu -serial stdio`
//! بدون emulator هم خروجی می‌گیریم؛ و در bare-metal دنیای واقعی هم اولین
//! ابزار دیباگ است.
//!
//! UART 16550 در پورت 0x3F8 (COM1):
//! - با baud rate divisor و LCR پیکربندی می‌شود
//! - نوشتن بایت = نوشتن در THR (offset 0) بعد از اینکه LSR (offset 5)
//!   بیت transmitter-empty (0x20) را نشان دهد

use core::fmt;
use crate::lazy::Lazy;
use crate::spin::Spinlock;

/// آدرس پایهٔ COM1
const COM1: u16 = 0x3F8;

// ───────────────────────── port I/O (inline asm) ─────────────────────────
// فقط با core::arch::asm! — بدون هیچ crate خارجی

/// نوشتن یک بایت در port
#[inline(always)]
pub unsafe fn outb(port: u16, value: u8) {
    core::arch::asm!("out dx, al", in("dx") port, in("al") value, options(nomem, nostack, preserves_flags));
}

/// خواندن یک بایت از port
#[inline(always)]
pub unsafe fn inb(port: u16) -> u8 {
    let value: u8;
    core::arch::asm!("in al, dx", out("al") value, in("dx") port, options(nomem, nostack, preserves_flags));
    value
}

/// انتظار کوتاه I/O (بعضی دستگاه‌های قدیمی نیاز دارند)
#[inline(always)]
pub unsafe fn io_wait() {
    // نوشتن به port 0x80 (POST port) تأخیر ~1µs می‌دهد — ترفند کلاسیک
    outb(0x80, 0);
}

/// کپسولهٔ UART یک پورت
pub struct Serial16550 {
    base: u16,
}

impl Serial16550 {
    /// مقداردهی UART: 38400 baud, 8N1, FIFO فعال
    pub fn init(&mut self) {
        let base = self.base;
        unsafe {
            // ۱) غیرفعال‌سازی وقفه‌های UART (فعلاً polling می‌نویسیم)
            outb(base + 1, 0x00);
            // ۲) DLAB=1 تا divisor قابل نوشتن باشد
            outb(base + 3, 0x80);
            // ۳) divisor = 3 → 38400 baud
            outb(base + 0, 0x03);
            outb(base + 1, 0x00);
            // ۴) 8N1: 8 bits, بدون parity, 1 stop
            outb(base + 3, 0x03);
            // ۵) FIFO فعال + پاک‌کردنش
            outb(base + 2, 0xC7);
            // ۶) RTS/DSR آماده (modem)
            outb(base + 4, 0x0B);
        }
    }

    /// آیا فرستنده خالی است؟
    fn transmit_empty(&self) -> bool {
        unsafe { inb(self.base + 5) & 0x20 != 0 }
    }

    /// نوشتن یک بایت (با polling)
    fn write_byte(&mut self, byte: u8) {
        while !self.transmit_empty() {
            core::hint::spin_loop();
        }
        unsafe { outb(self.base, byte) }
    }
}

impl fmt::Write for Serial16550 {
    fn write_str(&mut self, s: &str) -> fmt::Result {
        for &byte in s.as_bytes() {
            // CR/LF: ترمینال سریال نیاز به \r\n دارد
            let b: &[u8] = if byte == b'\n' { b"\r\n" } else { &[byte] };
            for &x in b {
                self.write_byte(x);
            }
        }
        Ok(())
    }
}

/// نویسندهٔ سراسری سریال — اولین استفاده، init می‌کند
pub static WRITER: Lazy<Spinlock<Serial16550>> = Lazy::new(|| {
    let mut serial = Serial16550 { base: COM1 };
    serial.init();
    Spinlock::new(serial)
});

/// چاپ در سریال (بدون قفل بلافاصله)
pub fn _serial_print(args: fmt::Arguments) {
    use core::fmt::Write;
    // قفل را می‌گیریم تا بندهای موازی نچسبند
    WRITER.force().lock().write_fmt(args).ok();
}

/// ماکرو: چاپ در سریال
#[macro_export]
macro_rules! serial_print {
    ($($arg:tt)*) => {
        $crate::serial::_serial_print(format_args!($($arg)*))
    };
}

/// ماکرو: چاپ در سریال با خط جدید
#[macro_export]
macro_rules! serial_println {
    () => ($crate::serial_print!("\n"));
    ($fmt:expr) => ($crate::serial_print!(concat!($fmt, "\n")));
    ($fmt:expr, $($arg:tt)*) => ($crate::serial_print!(concat!($fmt, "\n"), $($arg)*));
}
