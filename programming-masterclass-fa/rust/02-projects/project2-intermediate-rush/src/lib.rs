//! rush — یک mini shell آموزشی
//!
//! ماژول‌ها:
//! - `lexer`    : tokenizer با پشتیبانی quote/escape
//! - `expand`   : بسط متغیرهای محیطی ($VAR, ${VAR}, $?)
//! - `parser`   : AST و parser بازگشتی (pipeline، &&، ||، ;، redirect)
//! - `executor` : اجرای AST با std::process و pipeهای واقعی
//! - `builtins` : فرمان‌های داخلی (cd، echo، export، history، pwd، exit)
//! - `history`  : تاریخچهٔ فرمان‌ها در فایل
//! - `signals`  : نگذاشتن Ctrl-C شل را بکشد (FFI کوچک به libc)

pub mod builtins;
pub mod expand;
pub mod executor;
pub mod history;
pub mod lexer;
pub mod parser;
pub mod signals;

/// خطای یکپارچه
#[derive(Debug)]
pub enum ShellError {
    /// خطای نحوی (syntax)
    Syntax(String),
    /// خطای ورودی/خروجی (فایل redirect و…)
    Io(std::io::Error),
    /// فرمان داخلی خطا داد
    Builtin(String),
}

impl std::fmt::Display for ShellError {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        match self {
            ShellError::Syntax(m) => write!(f, "خطای نحوی: {}", m),
            ShellError::Io(e) => write!(f, "خطای IO: {}", e),
            ShellError::Builtin(m) => write!(f, "خطای فرمان داخلی: {}", m),
        }
    }
}

impl std::error::Error for ShellError {}

impl From<std::io::Error> for ShellError {
    fn from(e: std::io::Error) -> Self {
        ShellError::Io(e)
    }
}

/// نتیجهٔ اجرای یک خط: کد خروج (0 = موفق)
pub type ExecResult = i32;
