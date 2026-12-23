//! قفل spin خودنویس — جایگزین crate `spin`
//!
//! آموزش: چرا قفل؟ چون قبل از راه‌اندازی scheduler، هر انتظاری باید
//! «چرخش» باشد. قفل ما با AtomicBool و compare_exchange کار می‌کند و
//! قانون Rust را با unsafe impl Sync برآورده می‌کند (تضمین: Send برای T).

use core::cell::UnsafeCell;
use core::ops::{Deref, DerefMut};
use core::sync::atomic::{AtomicBool, Ordering};

/// قفل چرخشی (spinlock)
pub struct Spinlock<T> {
    locked: AtomicBool,
    value: UnsafeCell<T>,
}

// SAFETY: دسترسی فقط از طریق lock() و قفل تضمین می‌کند؛ T باید Send باشد
// تا بتوان مقدار را «از پشت قفل» به thread دیگر منتقل کرد.
unsafe impl<T: Send> Sync for Spinlock<T> {}

impl<T> Spinlock<T> {
    /// سازندهٔ const — برای static ها لازم است
    pub const fn new(value: T) -> Self {
        Spinlock {
            locked: AtomicBool::new(false),
            value: UnsafeCell::new(value),
        }
    }

    /// گرفتن قفل — تا آزاد شدن چرخش می‌کنیم
    pub fn lock(&self) -> SpinlockGuard<'_, T> {
        // compare_exchange_weak چون در x86 قفل «فازِ انتظار» ارزان‌تری دارد
        // (lock xchg) و false-های گاه‌به‌گاه (spurious) قابل تحمل‌اند.
        while self
            .locked
            .compare_exchange_weak(false, true, Ordering::Acquire, Ordering::Relaxed)
            .is_err()
        {
            // وقتی قفل گرفته شده، با Relaxed چرخش می‌کنیم (پرحمل بار کمتر)
            while self.locked.load(Ordering::Relaxed) {
                core::hint::spin_loop();
            }
        }
        // الان مالک قفل هستیم — Safe چون فقط یک guard هم‌زمان ممکن است
        SpinlockGuard { lock: self }
    }

    /// آیا قفل آزاد است؟ (فقط برای دیباگ)
    #[allow(dead_code)]
    pub fn is_locked(&self) -> bool {
        self.locked.load(Ordering::Relaxed)
    }
}

/// گارد قفل — با Drop قفل آزاد می‌شود (RAII)
pub struct SpinlockGuard<'a, T> {
    lock: &'a Spinlock<T>,
}

// SAFETY: گارد مثل &mut T رفتار می‌کند
unsafe impl<T: Send> Send for SpinlockGuard<'_, T> {}
unsafe impl<T: Sync> Sync for SpinlockGuard<'_, T> {}

impl<T> Deref for SpinlockGuard<'_, T> {
    type Target = T;
    fn deref(&self) -> &T {
        // SAFETY: قفل گرفته شده و دسترسی انحصاری داریم
        unsafe { &*self.lock.value.get() }
    }
}

impl<T> DerefMut for SpinlockGuard<'_, T> {
    fn deref_mut(&mut self) -> &mut T {
        // SAFETY: قفل گرفته شده و دسترسی انحصاری داریم
        unsafe { &mut *self.lock.value.get() }
    }
}

impl<T> Drop for SpinlockGuard<'_, T> {
    fn drop(&mut self) {
        // Release: نوشته‌های ما قبل از آزادسازی باید دیده شوند
        self.lock.locked.store(false, Ordering::Release);
    }
}
