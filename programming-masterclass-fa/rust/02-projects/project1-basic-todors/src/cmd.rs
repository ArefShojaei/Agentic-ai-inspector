//! پارس آرگومان‌های خط فرمان — دستی و بدون crate خارجی
//!
//! طراحی: مثل برنامه‌های واقعی، ورودی خام `Vec<String>` را به یک `enum Command`
//! «پارس» می‌کنیم. این الگو در Rust خیلی رایج است: داده خام → داده ساخت‌یافته.
//! نکته: چون همه چیزی که لازم داریم «به‌عنوان مالک» در Command ذخیره می‌شود،
//! پارس فقط یک بار ownership رشته‌ها را move می‌کند — بدون clone اضافه.

use crate::todo::Priority;
use crate::AppError;

/// فرمان کاربر پس از پارس
#[derive(Debug, PartialEq)]
pub enum Command {
    /// افزودن: `add <عنوان> [--priority|-p low|med|high]`
    Add { title: String, priority: Priority },
    /// نمایش: `list [--all] [--done|--pending]`
    List { all: bool, filter: crate::todo::Filter },
    /// انجام‌شده: `done <id>`
    Done { id: u32 },
    /// حذف: `remove <id>`
    Remove { id: u32 },
    /// راهنما
    Help,
}

/// پارس ورودی
pub fn parse(args: &[String]) -> Result<Command, AppError> {
    let mut it = args.iter();
    // اسم برنامه (argv[0]) را رد می‌کنیم
    let _program = it.next();

    let sub = it.next().ok_or_else(|| AppError::BadUsage("فرمانی وارد نشد".into()))?;
    let rest: Vec<&String> = it.collect();

    match sub.as_str() {
        "add" | "a" => parse_add(&rest),
        "list" | "ls" | "l" => parse_list(&rest),
        "done" | "d" => parse_id(&rest, "done").map(|id| Command::Done { id }),
        "remove" | "rm" | "r" => parse_id(&rest, "remove").map(|id| Command::Remove { id }),
        "help" | "h" | "--help" | "-h" => Ok(Command::Help),
        other => Err(AppError::BadUsage(format!("فرمان ناشناخته: «{}» — help را ببینید", other))),
    }
}

/// `add <title words...> [-p priority]`
fn parse_add(rest: &[&String]) -> Result<Command, AppError> {
    let mut title_parts: Vec<&str> = Vec::new();
    let mut priority = Priority::Medium; // پیش‌فرض
    let mut i = 0;
    while i < rest.len() {
        let a = rest[i].as_str();
        if a == "-p" || a == "--priority" {
            // مقدارش فلگ بعدی است
            let v = rest.get(i + 1).ok_or_else(|| {
                AppError::BadUsage("-p بدون مقدار — مثال: add «خرید نان» -p high".into())
            })?;
            priority = Priority::parse(v)
                .ok_or_else(|| AppError::BadUsage(format!("اولویت نامعتبر: «{}»", v)))?;
            i += 2;
            continue;
        }
        title_parts.push(a);
        i += 1;
    }
    if title_parts.is_empty() {
        return Err(AppError::BadUsage("عنوان خالی است — مثال: add «تمرین ownership»".into()));
    }
    // عنوان را با space می‌چسبانیم — کاربر لازم نیست quote بزند
    let title = title_parts.join(" ");
    Ok(Command::Add { title, priority })
}

/// `list [--all] [--pending|--done]`
fn parse_list(rest: &[&String]) -> Result<Command, AppError> {
    let mut all = false;
    let mut filter = crate::todo::Filter::All;
    for a in rest {
        match a.as_str() {
            "--all" | "-a" => all = true,
            "--pending" | "-P" => filter = crate::todo::Filter::Pending,
            "--done" | "-D" => filter = crate::todo::Filter::Done,
            other => {
                return Err(AppError::BadUsage(format!(
                    "گزینهٔ ناشناخته برای list: «{}»",
                    other
                )))
            }
        }
    }
    Ok(Command::List { all, filter })
}

/// `done|remove <id>` — id باید عدد مثبت باشد
fn parse_id(rest: &[&String], what: &str) -> Result<u32, AppError> {
    let raw = rest
        .first()
        .ok_or_else(|| AppError::BadUsage(format!("«{}» به شناسهٔ عددی نیاز دارد", what)))?;
    raw.trim()
        .parse::<u32>()
        .map_err(|_| AppError::BadUsage(format!("شناسه باید عدد باشد، نه «{}»", raw)))
}

/// راهنمای کامل
pub fn print_help() {
    println!("todors — مدیریت کارها با Rust (فقط std) 🦀

{}کاربرد:{} todors <فرمان> [آرگومان‌ها]

{}فرمان‌ها:{}
  add <عنوان...> [-p low|med|high]   افزودن کار جدید (پیش‌فرض: متوسط)
  list [-a|--all] [-P|--pending] [-D|--done]   نمایش کارها
  done <شناسه>                       علامت‌زدن به‌عنوان انجام‌شده
  remove <شناسه>                     حذف کار
  help                               همین راهنما

{}مثال‌ها:{}
  todors add یادگیری borrow checker -p high
  todors list
  todors list --done
  todors done 1
  todors remove 2",
        "\x1b[1m", "\x1b[0m",
        "\x1b[1m", "\x1b[0m",
        "\x1b[1m", "\x1b[0m");
}

#[cfg(test)]
mod tests {
    use super::*;

    fn argv(parts: &[&str]) -> Vec<String> {
        let mut v = vec![String::from("todors")];
        v.extend(parts.iter().map(|s| s.to_string()));
        v
    }

    #[test]
    fn no_args_is_error() {
        assert!(parse(&argv(&[])).is_err());
    }

    #[test]
    fn help_parses() {
        assert_eq!(parse(&argv(&["help"])).unwrap(), Command::Help);
        assert_eq!(parse(&argv(&["-h"])).unwrap(), Command::Help);
    }

    #[test]
    fn add_with_multiword_title() {
        let c = parse(&argv(&["add", "یادگیری", "ownership", "و", "lifetime"])).unwrap();
        match c {
            Command::Add { title, priority } => {
                assert_eq!(title, "یادگیری ownership و lifetime");
                assert_eq!(priority, Priority::Medium);
            }
            _ => panic!("نباید فرمان دیگری باشد"),
        }
    }

    #[test]
    fn add_with_priority_flag() {
        let c = parse(&argv(&["add", "تمرین", "-p", "high"])).unwrap();
        match c {
            Command::Add { priority, .. } => assert_eq!(priority, Priority::High),
            _ => panic!(),
        }
    }

    #[test]
    fn add_with_bad_priority_fails() {
        assert!(parse(&argv(&["add", "x", "-p", "خیلی زیاد"])).is_err());
    }

    #[test]
    fn list_flags() {
        assert!(matches!(
            parse(&argv(&["list", "--all"])).unwrap(),
            Command::List { all: true, .. }
        ));
        assert!(matches!(
            parse(&argv(&["l", "-D"])).unwrap(),
            Command::List { filter: crate::todo::Filter::Done, .. }
        ));
    }

    #[test]
    fn done_and_remove_ids() {
        assert_eq!(parse(&argv(&["done", "3"])).unwrap(), Command::Done { id: 3 });
        assert_eq!(parse(&argv(&["rm", "12"])).unwrap(), Command::Remove { id: 12 });
        assert!(parse(&argv(&["done", "abc"])).is_err());
        assert!(parse(&argv(&["done"])).is_err());
    }

    #[test]
    fn unknown_command_is_error() {
        assert!(parse(&argv(&["چرت"])).is_err());
    }
}
