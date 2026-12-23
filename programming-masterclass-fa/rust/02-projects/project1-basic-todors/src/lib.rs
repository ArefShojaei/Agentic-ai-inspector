//! کتابخانهٔ اصلی اپ todo — «todors»
//!
//! ساختار ماژول‌ها:
//! - `todo`   : مدل داده (struct Todo و enum Priority)
//! - `cmd`    : پارس آرگومان‌های خط فرمان به enum Command
//! - `storage`: ذخیره‌سازی JSON — سریالایزر/دیسریالایزر دستی (بدون crate خارجی)
//!
//! نکتهٔ آموزشی: کل پروژه فقط با std است تا نمایش بدهیم چقدر با هستهٔ زبان می‌شود ساخت.

pub mod cmd;
pub mod storage;
pub mod todo;

pub use todo::{Priority, Todo};

use std::fmt;

/// خطای یکپارچهٔ برنامه — همهٔ ماژول‌ها از همین استفاده می‌کنند
#[derive(Debug)]
pub enum AppError {
    /// خطای ذخیره/بارگذاری فایل
    Io(std::io::Error),
    /// فایل JSON خراب است
    Corrupted(String),
    /// آرگومان نامعتبر
    BadUsage(String),
}

impl fmt::Display for AppError {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            AppError::Io(e) => write!(f, "خطای فایل: {}", e),
            AppError::Corrupted(why) => write!(f, "فایل داده خراب است: {}", why),
            AppError::BadUsage(why) => write!(f, "کاربرد نادرست: {}", why),
        }
    }
}

impl std::error::Error for AppError {}

// با From، عملگر ? خودش io::Error را به AppError تبدیل می‌کند (فصل ۹)
impl From<std::io::Error> for AppError {
    fn from(e: std::io::Error) -> Self {
        AppError::Io(e)
    }
}

/// اجرای یک فرمان روی لیست کارها — قلب منطق برنامه
pub fn execute(command: cmd::Command, todos: &mut Vec<Todo>, store: &storage::Store) -> Result<(), AppError> {
    match command {
        cmd::Command::Add { title, priority } => {
            let id = todos.iter().map(|t| t.id).max().unwrap_or(0) + 1;
            let t = Todo::new(id, title, priority);
            println!("{} افزودن شد با شناسهٔ {}", "+", t.id);
            todos.push(t);
            storage::save(store, todos)?;
            Ok(())
        }
        cmd::Command::List { all, filter } => {
            todo::print_todos(todos, all, filter);
            Ok(())
        }
        cmd::Command::Done { id } => {
            let t = todos
                .iter_mut()
                .find(|t| t.id == id)
                .ok_or_else(|| AppError::BadUsage(format!("کار با شناسهٔ {} پیدا نشد", id)))?;
            t.mark_done();
            println!("{} کار «{}» انجام‌شده علامت خورد", "✓", t.title);
            storage::save(store, todos)?;
            Ok(())
        }
        cmd::Command::Remove { id } => {
            let before = todos.len();
            todos.retain(|t| t.id != id);
            if todos.len() == before {
                return Err(AppError::BadUsage(format!("کار با شناسهٔ {} پیدا نشد", id)));
            }
            println!("{} کار {} حذف شد", "×", id);
            storage::save(store, todos)?;
            Ok(())
        }
        cmd::Command::Help => {
            cmd::print_help();
            Ok(())
        }
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn sample() -> Vec<Todo> {
        vec![
            Todo::new(1, "یادگیری ownership".into(), Priority::High),
            Todo::new(2, "خرید نان".into(), Priority::Low),
        ]
    }

    #[test]
    fn add_appends_and_assigns_ids() {
        let mut todos = sample();
        let tmp = storage::Store::temp();
        let before = todos.len();
        execute(cmd::Command::Add { title: "تمرین".into(), priority: Priority::Medium }, &mut todos, &tmp).unwrap();
        assert_eq!(todos.len(), before + 1);
        assert_eq!(todos.last().unwrap().id, 3);
    }

    #[test]
    fn done_marks_existing() {
        let mut todos = sample();
        let tmp = storage::Store::temp();
        execute(cmd::Command::Done { id: 1 }, &mut todos, &tmp).unwrap();
        assert!(todos[0].done);
    }

    #[test]
    fn done_on_missing_id_is_error() {
        let mut todos = sample();
        let tmp = storage::Store::temp();
        assert!(execute(cmd::Command::Done { id: 99 }, &mut todos, &tmp).is_err());
    }

    #[test]
    fn remove_actually_removes() {
        let mut todos = sample();
        let tmp = storage::Store::temp();
        execute(cmd::Command::Remove { id: 2 }, &mut todos, &tmp).unwrap();
        assert_eq!(todos.len(), 1);
        assert_eq!(todos[0].id, 1);
    }
}
