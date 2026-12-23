//! نقطهٔ ورود برنامه — فقط لایهٔ نازکِ «چسب»
//!
//! الگوی استاندارد: منطق در lib.rs (قابل تست با cargo test)،
//! main.rs فقط محیط را آماده می‌کند و فراخوانی می‌نماید.

use std::process::ExitCode;
use todors::{cmd, execute, storage, AppError};

fn main() -> ExitCode {
    // آرگومان‌ها به‌صورت مالکیت (Vec<String>) می‌آیند — مستقیم به parser می‌دهیم
    let args: Vec<String> = std::env::args().collect();

    // مسیر ذخیره — قابل تغییر با متغیر محیطی TODORS_FILE
    let store = storage::Store::new(storage::Store::default_path());

    // پارس فرمان — خطا → راهنما
    let command = match cmd::parse(&args) {
        Ok(c) => c,
        Err(e) => {
            eprintln!("خطا: {}", e);
            cmd::print_help();
            return ExitCode::from(2);
        }
    };

    // بارگذاری وضعیت فعلی
    let mut todos = match storage::load(&store) {
        Ok(t) => t,
        Err(e) => {
            eprintln!("خطا: {}", e);
            return ExitCode::from(3);
        }
    };

    // اجرا
    match execute(command, &mut todos, &store) {
        Ok(()) => ExitCode::SUCCESS,
        Err(AppError::BadUsage(why)) => {
            eprintln!("خطا: {}", why);
            ExitCode::from(2)
        }
        Err(e) => {
            eprintln!("خطا: {}", e);
            ExitCode::from(1)
        }
    }
}
