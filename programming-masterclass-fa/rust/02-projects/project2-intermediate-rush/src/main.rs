//! rush — نقطهٔ ورود REPL
//!
//! جریان:
//! ```text
//! init signals + history
//! loop {
//!     print prompt
//!     read line           (EOF → خروج)
//!     push history
//!     tokenize + parse    (خطا → پیام و ادامه)
//!     execute             (exit → پایان)
//!     ثبت $?
//! }
//! save history
//! ```

use std::io::{BufRead, Write};
use rush::expand::ShellContext;
use rush::executor::{run_line, Outcome};
use rush::{history, parser, signals};

fn main() {
    // Ctrl-C شل را نکشد
    signals::ignore_sigint_in_shell();

    // تاریخچه از ~/.rush_history
    history::init();

    let interactive = is_interactive();

    // REPL — خواندن خطی (readline ساده). ورودی غیرتعاملی (pipe) هم پشتیبانی می‌شود.
    let stdin = std::io::stdin();
    let mut reader = stdin.lock();

    let mut ctx = ShellContext::default();

    loop {
        if interactive {
            // prompt رنگی: bold cyan
            print!("\x1b[1;36mrush\x1b[0m\x1b[1;32m>\x1b[0m ");
            // println! بعد از print! حتماً flush لازم است
            std::io::stdout().flush().ok();
        }

        let mut line = String::new();
        match reader.read_line(&mut line) {
            Ok(0) => break, // EOF (Ctrl-D) — خروج
            Ok(_) => {}
            Err(e) => {
                // خواندن با SIGINT قطع نشده چون IGN کردیم؛ خطای دیگر:
                if e.kind() == std::io::ErrorKind::Interrupted {
                    println!(); // خط جدید بعد از Ctrl-C
                    continue;
                }
                eprintln!("rush: خطای خواندن: {}", e);
                break;
            }
        }

        let trimmed = line.trim();
        if trimmed.is_empty() {
            continue;
        }
        // ذخیره در تاریخچه
        history::push(trimmed);

        // ─── tokenize + parse ───
        let tokens = match ctx.tokenize(trimmed) {
            Ok(t) => t,
            Err(e) => {
                eprintln!("rush: {}", e);
                history::set_last_status(2);
                continue;
            }
        };
        let ast = match parser::parse(tokens) {
            Ok(a) => a,
            Err(e) => {
                eprintln!("rush: {}", e);
                history::set_last_status(2);
                continue;
            }
        };

        // ─── execute ───
        match run_line(&ast) {
            Outcome::Exit(code) => {
                println!("خداحافظ! 👋");
                history::save();
                std::process::exit(code);
            }
            Outcome::Code(code) => {
                // $؟ برای خط بعدی
                history::set_last_status(code);
                ctx.last_status = code;
            }
        }
    }

    history::save();
    // مثل شل‌های واقعی: کد خروج شل = کد خروج آخرین فرمان
    std::process::exit(history::last_status());
}

/// آیا ورودی ترمینال است؟ (وقتی pipe می‌کنیم prompt نچاپیم)
fn is_interactive() -> bool {
    // راه ساده و portable: isatty از FFI — چون libc از قبل لینک است
    #[cfg(unix)]
    {
        extern "C" {
            fn isatty(fd: i32) -> i32;
        }
        // SAFETY: isatty فقط یک fd استاندارد را چک می‌کند
        unsafe { isatty(0) == 1 }
    }
    #[cfg(not(unix))]
    {
        false
    }
}
