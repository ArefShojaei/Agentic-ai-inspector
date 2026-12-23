//! executor — اجرای AST با std::process و pipeهای واقعی
//!
//! معماری:
//! ```text
//! run(node, stdin: Option<OwnedFd>, stdout: Option<OwnedFd>) → کد خروج
//! ```
//! - `Pipe(l, r)`: یک pipe می‌سازیم؛ l در write می‌نویسد، r از read می‌خواند
//! - `And/Or`: چپ را اجرا می‌کنیم، بر اساس کد خروج تصمیم می‌گیریم
//! - `Simple`: اگر builtin باشد در همان پروسهٔ شل اجرا می‌شود؛ وگرنه fork+exec
//!
//! نکتهٔ آموزشی مهم: تخصیص pipe با `std::io::pipe()` و تبدیل به
//! Stdio با `Stdio::from(fd)` — بدون حتی یک crate خارجی!

use crate::builtins;
use crate::parser::{Node, RedirKind, SimpleCommand};
use std::fs::File;
use std::io::Write;
use std::os::unix::io::OwnedFd;
use std::process::{Command, Stdio};

/// نتیجهٔ اجرای یک گره
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Outcome {
    /// شل باید تمام شود (exit)
    Exit(i32),
    /// کد خروج عادی
    Code(i32),
}

/// ورودی سطح بالا برای یک خط
pub fn run_line(node: &Node) -> Outcome {
    match run(node, None, None) {
        Outcome::Exit(c) => Outcome::Exit(c),
        Outcome::Code(c) => Outcome::Code(c),
    }
}

/// اجرای بازگشتی یک گره با fdهای احتمالی stdin/stdout
/// (mut چون در And/Or با Option::take مالکیت fd را برای شاخهٔ چپ «برمی‌داریم»)
fn run(node: &Node, mut stdin: Option<OwnedFd>, mut stdout: Option<OwnedFd>) -> Outcome {
    match node {
        Node::Simple(sc) => run_simple(sc, stdin, stdout),
        Node::Pipe(left, right) => run_pipe(left, right, stdin, stdout),
        Node::Seq(left, right) => {
            // ; — راست همیشه اجرا می‌شود؛ کد خروج = کد راست (مثل sh)
            match run(left, stdin.take(), stdout.take()) {
                Outcome::Exit(c) => Outcome::Exit(c),
                Outcome::Code(_) => run(right, stdin, stdout),
            }
        }
        Node::And(left, right) => {
            // && : راست فقط اگر چپ موفق (کد ۰)
            match run(left, stdin.take(), stdout.take()) {
                Outcome::Exit(c) => Outcome::Exit(c),
                Outcome::Code(0) => run(right, stdin, stdout),
                Outcome::Code(c) => Outcome::Code(c),
            }
        }
        Node::Or(left, right) => {
            // || : راست فقط اگر چپ ناموفق
            match run(left, stdin.take(), stdout.take()) {
                Outcome::Exit(c) => Outcome::Exit(c),
                Outcome::Code(0) => Outcome::Code(0),
                Outcome::Code(_) => run(right, stdin, stdout),
            }
        }
    }
}

/// اجرای pipeline: چپ | راست
fn run_pipe(
    left: &Node,
    right: &Node,
    stdin: Option<OwnedFd>,
    stdout: Option<OwnedFd>,
) -> Outcome {
    // ساخت pipe واقعی
    let (read_end, write_end) = match std::io::pipe() {
        Ok(p) => p,
        Err(e) => {
            eprintln!("rush: خطای ساخت pipe: {}", e);
            return Outcome::Code(1);
        }
    };

    // چپ: stdin از بیرون (اگر بود)، stdout → write end
    // راست: stdin → read end، stdout به بیرون (اگر بود)
    //
    // PipeReader/PipeWriter → OwnedFd (برای یکدستی با بقیهٔ کد)
    let read_fd: OwnedFd = read_end.into();
    let write_fd: OwnedFd = write_end.into();
    let left_out = run(left, stdin, Some(write_fd));
    let right_out = run(right, Some(read_fd), stdout);

    // اگر چپ خواست exit (مثل exit داخل pipeline)، آن را پاس می‌دهیم
    match left_out {
        Outcome::Exit(c) => return Outcome::Exit(c),
        Outcome::Code(_) => {}
    }
    match right_out {
        o => o,
    }
}

/// اجرای یک فرمان ساده
fn run_simple(sc: &SimpleCommand, stdin: Option<OwnedFd>, stdout: Option<OwnedFd>) -> Outcome {
    // ─── اول redirectها (هم برای builtin هم برای خارجی — مثل شل‌های واقعی) ───
    let mut stdin = stdin;
    let mut stdout = stdout;
    for r in &sc.redirects {
        match r.kind {
            RedirKind::In => {
                match File::open(&r.path) {
                    Ok(f) => {
                        stdin = Some(f.into());
                    }
                    Err(e) => {
                        eprintln!("rush: {}: {}", r.path, e);
                        return Outcome::Code(1);
                    }
                }
            }
            RedirKind::Out | RedirKind::Append => {
                let file = if r.kind == RedirKind::Out {
                    File::create(&r.path)
                } else {
                    std::fs::OpenOptions::new().append(true).create(true).open(&r.path)
                };
                match file {
                    Ok(f) => {
                        stdout = Some(f.into());
                    }
                    Err(e) => {
                        eprintln!("rush: {}: {}", r.path, e);
                        return Outcome::Code(1);
                    }
                }
            }
        }
    }

    // ─── فرمان داخلی؟ در همان پروسهٔ شل ───
    if let Some(builtin) = builtins::lookup(&sc.argv[0]) {
        return builtins::run_builtin(builtin, &sc.argv[1..], stdin, stdout);
    }

    // ─── فرمان خارجی: fork + exec ───
    let mut cmd = Command::new(&sc.argv[0]);
    cmd.args(&sc.argv[1..]);

    // Stdioها: اگر fd داریم از آن، وگرنه inherit
    cmd.stdin(stdin.map(Stdio::from).unwrap_or(Stdio::inherit()));
    cmd.stdout(stdout.map(Stdio::from).unwrap_or(Stdio::inherit()));
    cmd.stderr(Stdio::inherit());

    // در فرزند SIGINT را به حالت پیش‌فرض برمی‌گردانیم (signals.rs را ببینید)
    crate::signals::child_reset_sigint(&mut cmd);

    match cmd.spawn() {
        Ok(mut child) => {
            match child.wait() {
                Ok(status) => Outcome::Code(exit_code_of(&status)),
                Err(e) => {
                    eprintln!("rush: wait: {}", e);
                    Outcome::Code(1)
                }
            }
        }
        Err(e) if e.kind() == std::io::ErrorKind::NotFound => {
            eprintln!("rush: فرمان «{}» پیدا نشد", sc.argv[0]);
            Outcome::Code(127) // قرارداد استاندارد شل‌ها: 127 = not found
        }
        Err(e) => {
            eprintln!("rush: {}: {}", sc.argv[0], e);
            Outcome::Code(126)
        }
    }
}

/// استخراج کد خروج از ExitStatus (پشتیبانی از kill شدن با سیگنال)
fn exit_code_of(status: &std::process::ExitStatus) -> i32 {
    use std::os::unix::process::ExitStatusExt;
    if let Some(sig) = status.signal() {
        128 + sig // قرارداد POSIX: 128+signal
    } else {
        status.code().unwrap_or(1)
    }
}

/// echo-ish helper برای builtins وقتی در pipe هستند: نوشتن در fd
pub(crate) fn write_stdout(stdout: Option<OwnedFd>, text: &str) -> std::io::Result<()> {
    match stdout {
        Some(fd) => {
            // File از OwnedFd — بدون unsafe (Rust 1.70+)
            let mut f: File = fd.into();
            f.write_all(text.as_bytes())?;
            f.flush()
        }
        None => {
            // خروجی معمولی شل
            print!("{}", text);
            std::io::stdout().flush()
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;
    use crate::parser::parse;
    use crate::lexer::tokenize_with;

    fn no_env(_: &str) -> Option<String> {
        None
    }

    fn exec(line: &str) -> i32 {
        let node = parse(tokenize_with(line, no_env).unwrap()).unwrap();
        match run_line(&node) {
            Outcome::Code(c) | Outcome::Exit(c) => c,
        }
    }

    #[test]
    fn true_false_and_or() {
        assert_eq!(exec("true"), 0);
        assert_eq!(exec("false"), 1);
        // && و || منطق درست دارند:
        assert_eq!(exec("true && echo ok"), 0);
        assert_eq!(exec("false && echo nope"), 1);
        assert_eq!(exec("false || echo yes"), 0);
        assert_eq!(exec("true || echo nope"), 0);
        // کد خروج آخرین فرمان:
        assert_eq!(exec("false || false"), 1);
    }

    #[test]
    fn semicolon_runs_both_sides() {
        // ; هر دو طرف اجرا می‌شوند؛ کد خروج از آخری است — مثل sh
        assert_eq!(exec("false; true"), 0);
        assert_eq!(exec("true; false"), 1);
        assert_eq!(exec("false; false || true"), 0); // ترکیب با ||
    }

    #[test]
    fn pipeline_works() {
        // echo داخلی + cat خارجی از طریق pipe واقعی
        assert_eq!(exec("echo سلام | cat"), 0);
        assert_eq!(exec("echo abc | cat | cat | cat"), 0);
    }

    #[test]
    fn missing_command_is_127() {
        assert_eq!(exec("این_فرمان_وجود_ندارد_۹۹۹"), 127);
    }

    #[test]
    fn redirect_out_creates_file() {
        let tmp = std::env::temp_dir().join("rush_test_out.txt");
        let _ = std::fs::remove_file(&tmp);
        let line = format!("echo hello > {}", tmp.to_str().unwrap());
        assert_eq!(exec(&line), 0);
        let content = std::fs::read_to_string(&tmp).unwrap();
        assert_eq!(content, "hello\n");
        let _ = std::fs::remove_file(&tmp);
    }

    #[test]
    fn redirect_in_reads_file() {
        let tmp = std::env::temp_dir().join("rush_test_in.txt");
        std::fs::write(&tmp, b"test line\n").unwrap();
        let line = format!("cat < {}", tmp.to_str().unwrap());
        assert_eq!(exec(&line), 0);
        let _ = std::fs::remove_file(&tmp);
    }

    #[test]
    fn redirect_missing_input_is_error() {
        assert_eq!(exec("cat < /فایل/که/نیست/هرگز"), 1);
    }
}
