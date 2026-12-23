//! درایور کیبورد PS/2 — خواندن scancode از interrupt
//!
//! تئوری: کنترلر PS/2 دادهٔ کلید را در port 0x60 می‌گذارد و IRQ1 می‌فرستد.
//! ما در هندلر وقفه scancode را می‌خوانیم (Set 1) و به کاراکتر ترجمه می‌کنیم.
//!
//! این نسخهٔ آموزشی: پشتیبانی حروف/اعداد/فاصله/Enter/Backspace/Shift —
//! برای حروف فارسی به layout switch نیاز است که PS/2 به‌خودی‌خود ندارد.

use crate::println;

/// حالت Shift — فقط از هندلر وقفه دست می‌خورَد (تک‌هسته، بدون داده race)
static mut SHIFT: bool = false;

/// ترجمهٔ scancode → کاراکتر (بدون Shift)
fn map_plain(scancode: u8) -> Option<char> {
    Some(match scancode {
        0x02 => '1', 0x03 => '2', 0x04 => '3', 0x05 => '4', 0x06 => '5',
        0x07 => '6', 0x08 => '7', 0x09 => '8', 0x0A => '9', 0x0B => '0',
        0x0C => '-', 0x0D => '=',
        0x0E => '\x08', // Backspace
        0x0F => '\t',
        0x10 => 'q', 0x11 => 'w', 0x12 => 'e', 0x13 => 'r', 0x14 => 't',
        0x15 => 'y', 0x16 => 'u', 0x17 => 'i', 0x18 => 'o', 0x19 => 'p',
        0x1A => '[', 0x1B => ']',
        0x1C => '\n', // Enter
        0x1E => 'a', 0x1F => 's', 0x20 => 'd', 0x21 => 'f', 0x22 => 'g',
        0x23 => 'h', 0x24 => 'j', 0x25 => 'k', 0x26 => 'l',
        0x27 => ';', 0x28 => '\'',
        0x29 => '`',
        0x2B => '\\',
        0x2C => 'z', 0x2D => 'x', 0x2E => 'c', 0x2F => 'v', 0x30 => 'b',
        0x31 => 'n', 0x32 => 'm',
        0x33 => ',', 0x34 => '.', 0x35 => '/',
        0x39 => ' ',
        _ => return None, // کلیدهای دیگر (F-keys، کیپد و…) فعلاً پشتیبانی نمی‌شوند
    })
}

/// ترجمهٔ scancode → کاراکتر (با Shift)
fn map_shift(scancode: u8) -> Option<char> {
    Some(match scancode {
        0x02 => '!', 0x03 => '@', 0x04 => '#', 0x05 => '$', 0x06 => '%',
        0x07 => '^', 0x08 => '&', 0x09 => '*', 0x0A => '(', 0x0B => ')',
        0x0C => '_', 0x0D => '+',
        0x0F => '\t',
        0x10 => 'Q', 0x11 => 'W', 0x12 => 'E', 0x13 => 'R', 0x14 => 'T',
        0x15 => 'Y', 0x16 => 'U', 0x17 => 'I', 0x18 => 'O', 0x19 => 'P',
        0x1A => '{', 0x1B => '}',
        0x1C => '\n',
        0x1E => 'A', 0x1F => 'S', 0x20 => 'D', 0x21 => 'F', 0x22 => 'G',
        0x23 => 'H', 0x24 => 'J', 0x25 => 'K', 0x26 => 'L',
        0x27 => ':', 0x28 => '"',
        0x29 => '~',
        0x2B => '|',
        0x2C => 'Z', 0x2D => 'X', 0x2E => 'C', 0x2F => 'V', 0x30 => 'B',
        0x31 => 'N', 0x32 => 'M',
        0x33 => '<', 0x34 => '>', 0x35 => '?',
        0x39 => ' ',
        _ => return None,
    })
}

/// scancodeهای خاص Set 1
const SCAN_LSHIFT: u8 = 0x2A;
const SCAN_RSHIFT: u8 = 0x36;
const SCAN_RELEASE_BIT: u8 = 0x80;

/// ورودی از هندلر وقفه
pub fn handle_scancode(scancode: u8) {
    // رهاشدن کلید؟ (Set 1: بیت ۷)
    if scancode & SCAN_RELEASE_BIT != 0 {
        let released = scancode & !SCAN_RELEASE_BIT;
        if released == SCAN_LSHIFT || released == SCAN_RSHIFT {
            // SAFETY: دسترسی فقط از هندلر وقفه (تک‌هسته) — داده race ممکن نیست
            unsafe { SHIFT = false };
        }
        return; // رهاشده‌ها را نمایش نمی‌دهیم
    }

    match scancode {
        SCAN_LSHIFT | SCAN_RSHIFT => {
            // SAFETY: مثل بالا
            unsafe { SHIFT = true };
        }
        _ => {
            // SAFETY: مثل بالا — فقط خواندن
            let shift = unsafe { SHIFT };
            let ch = if shift { map_shift(scancode) } else { map_plain(scancode) };
            if let Some(c) = ch {
                // char تک‌بایتی‌های ASCII مستقیم چاپ می‌شوند؛
                // Backspace و Enter به writer ارجاع داده می‌شوند
                println!("{}", c);
            }
        }
    }
}
