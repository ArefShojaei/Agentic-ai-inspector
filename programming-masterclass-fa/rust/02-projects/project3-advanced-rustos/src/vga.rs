//! درایور بافر متن VGA — نوشتن روی صفحه (0xB8000)
//!
//! تئوری: کارت VGA در «حالت متن» (mode 3) بافر 80×25 را در آدرس فیزیکی
//! 0xB8000 نگه می‌دارد. هر کاراکتر ۲ بایت است:
//!
//! ```text
//! بایت ۰: ASCII کاراکتر
//! بایت ۱: attribute — [پس‌زمینه(۳بیت) | blink(۱) | پیش‌زمینه(۴بیت)]
//! ```
//!
//! نوشتن مستقیم در آن آدرس حافظه (memory-mapped I/O) یعنی «چاپ» — بدون
//! هیچ syscall یا درایوری! همین سادگی است که OS آموزشی را ممکن می‌کند.

use core::fmt;
use crate::lazy::Lazy;
use crate::spin::Spinlock;
// Volatile خودنویس — انتهای همین فایل تعریف شده (جایگزین crate volatile)

/// رنگ‌های VGA (۴ بیت)
#[allow(dead_code)]
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
#[repr(u8)]
pub enum Color {
    Black = 0x0,
    Blue = 0x1,
    Green = 0x2,
    Cyan = 0x3,
    Red = 0x4,
    Magenta = 0x5,
    Brown = 0x6,
    LightGray = 0x7,
    DarkGray = 0x8,
    LightBlue = 0x9,
    LightGreen = 0xa,
    LightCyan = 0xb,
    LightRed = 0xc,
    Pink = 0xd,
    Yellow = 0xe,
    White = 0xf,
}

/// رنگ کامل (پس‌زمینه + پیش‌زمینه)
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
#[repr(transparent)]
pub struct ColorCode(u8);

impl ColorCode {
    pub const fn new(foreground: Color, background: Color) -> ColorCode {
        ColorCode((background as u8) << 4 | (foreground as u8))
    }
}

/// یک سلول صفحه
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
#[repr(C)]
struct ScreenChar {
    ascii_character: u8,
    color_code: ColorCode,
}

/// ابعاد صفحه
const BUFFER_HEIGHT: usize = 25;
const BUFFER_WIDTH: usize = 80;

/// نویسندهٔ صفحه
pub struct Writer {
    column_position: usize,
    color_code: ColorCode,
    /// بافر — Volatile تا کامپایلر «حذفِ» نوشتن‌هایمان نکند
    buffer: &'static mut [[Volatile<ScreenChar>; BUFFER_WIDTH]; BUFFER_HEIGHT],
}

impl Writer {
    /// نوشتن یک بایت خام
    pub fn write_byte(&mut self, byte: u8) {
        match byte {
            b'\n' => self.new_line(),
            0x08 => self.backspace(), // Backspace
            byte => {
                if self.column_position >= BUFFER_WIDTH {
                    self.new_line();
                }
                let row = BUFFER_HEIGHT - 1;
                let col = self.column_position;
                let color_code = self.color_code;
                self.buffer[row][col].write(ScreenChar {
                    ascii_character: byte,
                    color_code,
                });
                self.column_position += 1;
            }
        }
    }

    /// نوشتن رشتهٔ UTF-8 — بایت‌های غیر ASCII به‌صورت ■ نمایش می‌یابند
    pub fn write_string(&mut self, s: &str) {
        for byte in s.bytes() {
            match byte {
                // قابل نمایش در VGA (ASCII چاپی یا newline/backspace)
                0x20..=0x7e | b'\n' | 0x08 => self.write_byte(byte),
                // کاراکترهای بزرگ‌تر از ASCII (مثل فارسی) — یک مربع
                _ => self.write_byte(0xfe),
            }
        }
    }

    /// خط جدید + اسکرول
    fn new_line(&mut self) {
        // همهٔ خط‌ها را یک ردیف به بالا بریز
        for row in 1..BUFFER_HEIGHT {
            for col in 0..BUFFER_WIDTH {
                let character = self.buffer[row][col].read();
                self.buffer[row - 1][col].write(character);
            }
        }
        self.clear_row(BUFFER_HEIGHT - 1);
        self.column_position = 0;
    }

    /// پاک‌کردن خط آخر
    fn clear_row(&mut self, row: usize) {
        let blank = ScreenChar {
            ascii_character: b' ',
            color_code: self.color_code,
        };
        for col in 0..BUFFER_WIDTH {
            self.buffer[row][col].write(blank);
        }
    }

    /// حذف یک کاراکتر از انتهای خط (برای Backspace کیبورد)
    fn backspace(&mut self) {
        if self.column_position > 0 {
            self.column_position -= 1;
            let row = BUFFER_HEIGHT - 1;
            self.buffer[row][self.column_position].write(ScreenChar {
                ascii_character: b' ',
                color_code: self.color_code,
            });
        }
    }
}

impl fmt::Write for Writer {
    fn write_str(&mut self, s: &str) -> fmt::Result {
        self.write_string(s);
        Ok(())
    }
}

/// رنگ پیش‌فرض: زرد روشن روی مشکی
const DEFAULT_COLOR: ColorCode = ColorCode::new(Color::Yellow, Color::Black);

/// آدرس بافر VGA
const VGA_BUFFER: *mut [[Volatile<ScreenChar>; BUFFER_WIDTH]; BUFFER_HEIGHT] =
    0xB8000 as *mut _;

/// نویسندهٔ سراسری صفحه
pub static WRITER: Lazy<Spinlock<Writer>> = Lazy::new(|| {
    // SAFETY: 0xB8000 آدرس معتبر بافر VGA در حالت متن است؛ نوشتن در آن
    // منحصر به WRITER است (پشت Spinlock).
    let buffer = unsafe { &mut *VGA_BUFFER };
    // پاک‌کردن صفحه در شروع
    for row in 0..BUFFER_HEIGHT {
        for col in 0..BUFFER_WIDTH {
            buffer[row][col].write(ScreenChar {
                ascii_character: b' ',
                color_code: DEFAULT_COLOR,
            });
        }
    }
    Spinlock::new(Writer {
        column_position: 0,
        color_code: DEFAULT_COLOR,
        buffer,
    })
});

/// تابع پشتیبان ماکرو print!
pub fn _print(args: fmt::Arguments) {
    use core::fmt::Write;
    WRITER.force().lock().write_fmt(args).ok();
}

/// ماکرو: چاپ
#[macro_export]
macro_rules! print {
    ($($arg:tt)*) => ($crate::vga::_print(format_args!($($arg)*)));
}

/// ماکرو: چاپ با خط جدید
#[macro_export]
macro_rules! println {
    () => ($crate::print!("\n"));
    ($fmt:expr) => ($crate::print!(concat!($fmt, "\n")));
    ($fmt:expr, $($arg:tt)*) => ($crate::print!(concat!($fmt, "\n"), $($arg)*));
}

// ═══════════════ Volatile خودنویس (جایگزین crate volatile) ═══════════════

/// پوششی که کامپایلر را مجبور می‌کند خواندن/نوشتن را «واقعاً» انجام دهد
///
/// آموزش: اگر مستقیم روی [[ScreenChar; 80]; 25] بنویسیم، LLVM فکر می‌کند
/// هیچ‌کس این حافظه را نمی‌بیند (فقط ما آن را نوشتیم) و نوشتن را DCE
/// می‌کند! volatile یعنی «این حافظه برای دنیای بیرون مهم است».
#[repr(transparent)]
pub struct Volatile<T> {
    value: T,
}

impl<T: Copy> Volatile<T> {
    /// ساخت
    #[allow(dead_code)]
    pub const fn new(value: T) -> Self {
        Volatile { value }
    }

    /// خواندن volatile
    pub fn read(&self) -> T {
        // SAFETY: خواندن volatile خودِ مقدار — منطقی برای mmio
        unsafe { core::ptr::read_volatile(&self.value) }
    }

    /// نوشتن volatile
    pub fn write(&mut self, value: T) {
        // SAFETY: نوشتن volatile خودِ مقدار — منطقی برای mmio
        unsafe { core::ptr::write_volatile(&mut self.value, value) }
    }
}
