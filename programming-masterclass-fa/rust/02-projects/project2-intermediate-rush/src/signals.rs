//! مدیریت signal — بدون crate خارجی
//!
//! مشکل: Ctrl-C (SIGINT) به کل «گروه پروسه» می‌رسد؛ یعنی هم شل هم فرزند.
//! اگر کاری نکنیم، شل هم می‌میرد — رفتار بد برای یک REPL.
//!
//! راه‌حل (همان کاری که شل‌های واقعی می‌کنند، ساده‌شده):
//!  1) در شل: SIGINT را «نادیده» می‌گیریم (SIG_IGN)
//!  2) در فرزند: قبل از exec به حالت پیش‌فرض برمی‌گردانیم (SIG_DFL) با pre_exec
//!
//! چطور بدون crate `libc`؟ با FFI مستقیم: std خودش با libc لینک است، پس فقط
//! امضای `signal` را declare می‌کنیم. این «بدون وابستگی» است ولی `unsafe` دارد —
//! جایی معتبر برای استفادهٔ کنترل‌شدهٔ unsafe!

#[cfg(unix)]
mod imp {
    use std::os::unix::process::CommandExt;
    use std::process::Command;

    // شماره‌های POSIX (x86_64 linux)
    const SIGINT: i32 = 2;
    // handlerهای خاص
    const SIG_DFL: usize = 0; // حالت پیش‌فرض
    const SIG_IGN: usize = 1; // نادیده گرفتن

    // FFI — امضای تابع signal از libc (که std به آن لینک است)
    extern "C" {
        fn signal(signum: i32, handler: usize) -> usize;
    }

    /// در شل: Ctrl-C شل را نمی‌کشد (فقط prompt جدید چاپ می‌شود)
    pub fn ignore_sigint_in_shell() {
        // SAFETY: signal() با ثابت‌های معتبر و thread امن فراخوانی می‌شود —
        // این تنها بار فراخوانی است و قبل از spawn کردن فرزندان.
        unsafe {
            signal(SIGINT, SIG_IGN);
        }
    }

    /// در فرزند: SIGINT به حالت پیش‌فرض برمی‌گردد تا Ctrl-C بتواند فرزند را بکشد
    pub fn child_reset_sigint(cmd: &mut Command) {
        // SAFETY: pre_exec بین fork و exec اجرا می‌شود؛ فقط توابع async-signal-safe
        // مجازند — signal() چنین است. خطای محتمل هم نیست.
        unsafe {
            cmd.pre_exec(|| {
                signal(SIGINT, SIG_DFL);
                Ok(())
            });
        }
    }
}

#[cfg(not(unix))]
mod imp {
    use std::process::Command;

    pub fn ignore_sigint_in_shell() {}
    pub fn child_reset_sigint(_cmd: &mut Command) {}
}

pub use imp::{child_reset_sigint, ignore_sigint_in_shell};

#[cfg(test)]
mod tests {
    #[test]
    fn child_can_be_built_with_reset() {
        // فقط بررسی اینکه pre_exec روی Command نصب می‌شود بدون panic
        let mut cmd = std::process::Command::new("true");
        super::child_reset_sigint(&mut cmd);
        // spawn نمی‌کنیم — فقط ساخت
    }
}
