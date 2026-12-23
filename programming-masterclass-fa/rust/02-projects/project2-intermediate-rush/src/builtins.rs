//! فرمان‌های داخلی (builtins) — در همان پروسهٔ شل اجرا می‌شوند
//!
//! چرا builtin؟ چون تغییر وضعیت شل (cd، export، history) در فرزند بی‌معناست:
//! فرزند پروسهٔ جدا است و مرده می‌شود!
//!
//! | فرمان    | کار | نکته |
//! |----------|-----|------|
//! | cd       | تغییر دایرکتوری | std::env::set_current_dir |
//! | echo     | چاپ | در pipe به fd می‌نویسد (executor::write_stdout) |
//! | export   | VAR=val | std::env::set_var |
//! | history  | تاریخچه | ماژول history |
//! | pwd      | مسیر جاری | std::env::current_dir |
//! | exit     | خروج | Outcome::Exit به REPL |
//! | help     | راهنما | |

use crate::executor::{write_stdout, Outcome};
use crate::history;
use std::os::unix::io::OwnedFd;

/// شناسهٔ builtinها
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Builtin {
    Cd,
    Echo,
    Export,
    History,
    Pwd,
    Exit,
    Help,
    Status,
}

/// نگاه کردن: آیا این نام فرمان داخلی است؟
pub fn lookup(name: &str) -> Option<Builtin> {
    Some(match name {
        "cd" => Builtin::Cd,
        "echo" => Builtin::Echo,
        "export" => Builtin::Export,
        "history" => Builtin::History,
        "pwd" => Builtin::Pwd,
        "exit" | "quit" => Builtin::Exit,
        "help" => Builtin::Help,
        "status" => Builtin::Status,
        _ => return None,
    })
}

/// اجرای builtin
pub fn run_builtin(
    b: Builtin,
    args: &[String],
    stdin: Option<OwnedFd>,
    stdout: Option<OwnedFd>,
) -> Outcome {
    let _ = stdin; // داخلی‌ها از stdin نمی‌خوانند (ساده‌سازی)
    match b {
        Builtin::Cd => cd(args),
        Builtin::Echo => echo(args, stdout),
        Builtin::Export => export(args),
        Builtin::History => show_history(stdout),
        Builtin::Pwd => {
            let pwd = std::env::current_dir()
                .map(|p| p.to_string_lossy().into_owned())
                .unwrap_or_else(|_| "?".into());
            write_stdout(stdout, &format!("{}\n", pwd)).ok();
            Outcome::Code(0)
        }
        Builtin::Exit => {
            let code = args
                .first()
                .and_then(|s| s.trim().parse::<i32>().ok())
                .unwrap_or(0);
            Outcome::Exit(code)
        }
        Builtin::Help => {
            let text = help_text();
            write_stdout(stdout, &text).ok();
            Outcome::Code(0)
        }
        Builtin::Status => {
            let text = format!("آخرین کد خروج: {}\n", history::last_status());
            write_stdout(stdout, &text).ok();
            Outcome::Code(0)
        }
    }
}

/// cd [مسیر] — پیش‌فرض HOME
fn cd(args: &[String]) -> Outcome {
    // نکته: home یک String مالک است تا target قرضِ معتبری داشته باشد
    let home = std::env::var("HOME").unwrap_or_else(|_| String::from("."));
    let target = args.first().map(String::as_str).unwrap_or(home.as_str());
    match std::env::set_current_dir(target) {
        Ok(()) => Outcome::Code(0),
        Err(e) => {
            eprintln!("rush cd: {}: {}", target, e);
            Outcome::Code(1)
        }
    }
}

/// echo args... [-n]
fn echo(args: &[String], stdout: Option<OwnedFd>) -> Outcome {
    let mut text = args.join(" ");
    let mut newline = true;
    // -n : بدون خط جدید
    if let Some(last) = args.last() {
        if last == "-n" {
            // آرگومان -n واقعاً آخرین بود — از پیام حذفش می‌کنیم
            text = args[..args.len() - 1].join(" ");
            newline = false;
        }
    }
    if newline {
        text.push('\n');
    }
    // مقدار «تولیدشده» → write_stdout مالکش می‌شود
    write_stdout(stdout, &text).ok();
    Outcome::Code(0)
}

/// export VAR=value [VAR2=value2]
fn export(args: &[String]) -> Outcome {
    if args.is_empty() {
        // بدون آرگومان: همهٔ متغیرها را نشان بده
        let mut vars: Vec<String> = std::env::vars().map(|(k, v)| format!("{}={}", k, v)).collect();
        vars.sort();
        for v in vars {
            println!("{}", v);
        }
        return Outcome::Code(0);
    }
    let mut ok = true;
    for a in args {
        // فقط قسمت اول «=» جدا می‌شود — partition کامل نیست چون value ممکن است = داشته باشد
        if let Some(eq) = a.find('=') {
            let (key, value) = a.split_at(eq);
            let value = &value[1..]; // خود = را رد کن
            std::env::set_var(key, value);
        } else {
            // export VAR — مقدار فعلی را «منتشر» کن (اگر در محیط شل است)
            if std::env::var(a).is_ok() {
                // در Rust محیط شل و فرزندان یکی است — چیزی برای منتشر کردن نیست
                // (ساده‌سازی: set_var قبلاً همین کار را می‌کند)
            } else {
                eprintln!("rush export: «{}» مقداری ندارد", a);
                ok = false;
            }
        }
    }
    if ok {
        Outcome::Code(0)
    } else {
        Outcome::Code(1)
    }
}

/// history — نمایش تاریخچه
fn show_history(stdout: Option<OwnedFd>) -> Outcome {
    let mut text = String::new();
    for (i, entry) in history::entries().iter().enumerate() {
        text.push_str(&format!("{:>4}  {}\n", i + 1, entry));
    }
    if history::entries().is_empty() {
        text.push_str("(تاریخچه خالی است)\n");
    }
    write_stdout(stdout, &text).ok();
    Outcome::Code(0)
}

/// متن راهنما
fn help_text() -> String {
    format!(
        "rush {} — mini shell آموزشی (فقط std)

فرمان‌های داخلی:
  cd [مسیر]              تغییر دایرکتوری (پیش‌فرض $HOME)
  echo متن... [-n]       چاپ متن
  export VAR=مقدار       تنظیم متغیر محیطی
  history               نمایش تاریخچه
  pwd                   مسیر جاری
  status                کد خروج آخرین فرمان
  exit [کد]             خروج از شل
  help                  همین راهنما

سینتکس پشتیبانی‌شده:
  cmd1 | cmd2           pipeline
  cmd > فایل            خروجی به فایل (بازنویسی)
  cmd >> فایل           خروجی به فایل (الحاق)
  cmd < فایل            ورودی از فایل
  cmd1 && cmd2          اجرای دومی اگر اولی موفق
  cmd1 || cmd2          اجرای دومی اگر اولی ناموفق
  $VAR  ${{VAR}}  $?      بسط متغیر / کد خروج قبلی
  'literal'  \"expand\"     نقل‌قول‌ها + \\\\ escape
",
        env!("CARGO_PKG_VERSION")
    )
}

#[cfg(test)]
mod tests {
    use super::*;

    fn run_args(b: Builtin, args: &[&str]) -> Outcome {
        let owned: Vec<String> = args.iter().map(|s| s.to_string()).collect();
        run_builtin(b, &owned, None, None)
    }

    #[test]
    fn lookup_works() {
        assert_eq!(lookup("cd"), Some(Builtin::Cd));
        assert_eq!(lookup("echo"), Some(Builtin::Echo));
        assert_eq!(lookup("cat"), None);
    }

    #[test]
    fn echo_returns_zero() {
        assert_eq!(run_args(Builtin::Echo, &["سلام"]), Outcome::Code(0));
    }

    #[test]
    fn cd_to_bad_dir_fails() {
        assert_eq!(
            run_args(Builtin::Cd, &["/مسیری/که/هرگز/وجود/ندارد"]),
            Outcome::Code(1)
        );
    }

    #[test]
    fn cd_home_and_back() {
        let before = std::env::current_dir().unwrap();
        let home = std::env::var("HOME").unwrap();
        assert_eq!(run_args(Builtin::Cd, &[]), Outcome::Code(0));
        assert_eq!(std::env::current_dir().unwrap(), std::path::PathBuf::from(home));
        std::env::set_current_dir(before).unwrap();
    }

    #[test]
    fn exit_code_parsed() {
        assert_eq!(run_args(Builtin::Exit, &["7"]), Outcome::Exit(7));
        assert_eq!(run_args(Builtin::Exit, &[]), Outcome::Exit(0));
    }

    #[test]
    fn export_sets_var() {
        assert_eq!(run_args(Builtin::Export, &["RUSH_EXPORT_TEST=hello"]), Outcome::Code(0));
        assert_eq!(std::env::var("RUSH_EXPORT_TEST").unwrap(), "hello");
        let _ = std::env::remove_var("RUSH_EXPORT_TEST");
    }

    #[test]
    fn export_with_equals_in_value() {
        assert_eq!(run_args(Builtin::Export, &["X=a=b"]), Outcome::Code(0));
        assert_eq!(std::env::var("X").unwrap(), "a=b");
        let _ = std::env::remove_var("X");
    }
}
