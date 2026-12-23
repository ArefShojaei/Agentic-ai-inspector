//! Lazy خودنویس — جایگزین crate `lazy_static` / `once_cell`
//!
//! مشکل: WRITER باید static باشد (همه‌جا در دسترس) ولی `println!`
//! قبل از main هم لازم است؛ مقداردهی هم runtime دارد (آدرس بافر VGA).
//! راه‌حل: ساخت «تنبل» — اولین استفاده مقدار را می‌سازد و نگه می‌دارد.

use core::cell::UnsafeCell;
use core::sync::atomic::{AtomicU8, Ordering};

/// حالت‌های سلول
const UNINIT: u8 = 0;
const RUNNING: u8 = 1;
const READY: u8 = 2;

/// مقدار تنبل — با سازنده در اولین دسترسی ساخته می‌شود
pub struct Lazy<T, F = fn() -> T> {
    state: AtomicU8,
    init: F,
    value: UnsafeCell<Option<T>>,
}

impl<T, F: Fn() -> T> Lazy<T, F> {
    /// سازندهٔ const — static با سازندهٔ runtime
    pub const fn new(init: F) -> Self {
        Lazy {
            state: AtomicU8::new(UNINIT),
            init,
            value: UnsafeCell::new(None),
        }
    }

    /// دسترسی — در صورت نیاز مقدار می‌سازد و همیشه reference می‌دهد
    pub fn force(&self) -> &T {
        // مسیر سریع: از قبل ساخته شده
        if self.state.load(Ordering::Acquire) != READY {
            self.init_once();
        }
        // SAFETY: بعد از READY دیگر هیچ فراخوانی initOnceای رخ نمی‌دهد و
        // فقط خواندن Option داریم — reference پایدار برمی‌گردیم.
        unsafe {
            (*self.value.get())
                .as_ref()
                .expect("Lazy: init مقدار نساخت؟!")
        }
    }

    fn init_once(&self) {
        match self.state.compare_exchange(
            UNINIT,
            RUNNING,
            Ordering::Acquire,
            Ordering::Acquire,
        ) {
            Ok(_) => {
                // ما برندهٔ «ساخت» شدیم
                let value = (self.init)();
                // SAFETY: فقط این thread در حالت RUNNING می‌نویسد
                unsafe {
                    *self.value.get() = Some(value);
                }
                self.state.store(READY, Ordering::Release);
            }
            Err(RUNNING) => {
                // دیگری در حال ساخت است — تا READY چرخش می‌کنیم
                while self.state.load(Ordering::Acquire) != READY {
                    core::hint::spin_loop();
                }
            }
            Err(_) => {} // READY — هیچ
        }
    }
}

// SAFETY: دسترسی از طریق force() است که همگام‌سازی لازم را انجام می‌دهد
unsafe impl<T: Send + Sync, F: Send + Sync> Sync for Lazy<T, F> {}
