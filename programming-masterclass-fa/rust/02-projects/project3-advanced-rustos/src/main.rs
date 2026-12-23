//! rustos — هستهٔ آموزشی x86_64 با Rust
//!
//! این فایل نقطهٔ ورود هسته است. bootloader پس از آماده‌کردن حالت long mode
//! و یک محیط اجرای bare-metal، تابع `_start` را صدا می‌زند.
//!
//! علامت‌های مهم:
//! - `#![no_std]`     : بدون کتابخانهٔ استاندارد — نه allocator، نه heap، نه thread!
//! - `#![no_main]`    : تابع main معمولی نداریم؛ نقطهٔ ورود را خودمان تعریف می‌کنیم
//! - `#[panic_handler]`: در no_std باید رفتار panic را خودمان بنویسیم

#![no_std]
#![no_main]
#![feature(abi_x86_interrupt)]
#![allow(static_mut_refs)] // static mut در تک‌هستهٔ init قابل قبول است

mod interrupts;
mod keyboard;
mod lazy;
mod serial;
mod spin;
mod vga;

use core::panic::PanicInfo;

/// نقطهٔ ورود هسته — bootloader این را صدا می‌زند
#[no_mangle]
pub extern "C" fn _start(boot_info: &'static bootloader::BootInfo) -> ! {
    // ۱) خروجی اولیه: سریال + VGA
    serial_println!("rustos v{} booting…", env!("CARGO_PKG_VERSION"));
    println!("rustos: A minimal educational OS in Rust");
    println!("==========================================");
    println!("");

    // ۲) وقفه‌ها: IDT + PIC remap + sti
    interrupts::init();
    serial_println!("[OK] interrupts: IDT loaded, PIC remapped, sti");

    // ۳) اطلاعات memory map از bootloader (فقط خلاصه)
    {
        let usable = boot_info
            .memory_map
            .iter()
            .filter(|r| r.region_type == bootloader::bootinfo::MemoryRegionType::Usable)
            .count();
        println!("[OK] memory: {} usable region(s)", usable);
    }

    // ۴) تست exception handler با int3 (برگشت‌پذیر و امن)
    interrupts::trigger_breakpoint();
    serial_println!("[OK] int3 returned safely — exceptions work");

    // ۵) نمایش زمان‌بندی
    println!("[OK] timer + keyboard interrupts enabled");
    println!("");
    println!("Type something (keyboard IRQ1):");

    // حلقهٔ اصلی — با hlt منتظر وقفه‌ها می‌مانیم
    // (hlt پردازنده را خواب می‌کند تا وقفهٔ بعدی — انرژی‌بهینه)
    let mut last_ms: u64 = 0;
    loop {
        unsafe { core::arch::asm!("hlt", options(nomem, nostack, preserves_flags)) };
        let now = interrupts::uptime_ms();
        if now - last_ms >= 10000 {
            // هر ۱۰ ثانیه یک خط وضعیت
            println!("[uptime] {} ms — hlt-idle, waiting for interrupts", now);
            last_ms = now;
        }
    }
}

/// هندلر panic — در no_std باید خودش تعریف شود
#[panic_handler]
fn panic(info: &PanicInfo) -> ! {
    // اول سریال (برای دیباگ QEMU) بعد صفحه
    serial_println!("[PANIC] {}", info);
    println!("[PANIC] {}", info);
    loop {
        unsafe { core::arch::asm!("hlt", options(nomem, nostack, preserves_flags)) };
    }
}
