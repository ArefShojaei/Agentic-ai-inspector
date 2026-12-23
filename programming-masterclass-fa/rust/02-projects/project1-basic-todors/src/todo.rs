//! مدل دادهٔ کارها (todo)
//!
//! نکته‌های آموزشی این فایل:
//! - struct با derive های استاندارد
//! - enum با داده (Priority)
//! - impl و associated function

use std::fmt;

/// اولویت کار
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Priority {
    Low,
    Medium,
    High,
}

impl Priority {
    /// از رشتهٔ کاربر به enum — بدون panic، Result برمی‌گردانیم (فصل ۹)
    pub fn parse(s: &str) -> Option<Priority> {
        match s.to_ascii_lowercase().as_str() {
            "low" | "l" | "کم" => Some(Priority::Low),
            "med" | "medium" | "m" | "متوسط" => Some(Priority::Medium),
            "high" | "h" | "زیاد" | "بالا" => Some(Priority::High),
            _ => None,
        }
    }

    /// برچسب فارسی برای نمایش
    pub fn label(&self) -> &'static str {
        match self {
            Priority::Low => "کم",
            Priority::Medium => "متوسط",
            Priority::High => "زیاد",
        }
    }

    /// نمایش JSON — برای سریالایزر دستی (storage.rs)
    pub fn to_json(&self) -> &'static str {
        match self {
            Priority::Low => "low",
            Priority::Medium => "medium",
            Priority::High => "high",
        }
    }

    pub fn from_json(s: &str) -> Option<Priority> {
        Priority::parse(s)
    }
}

/// یک کار (todo item)
#[derive(Debug, Clone, PartialEq)]
pub struct Todo {
    pub id: u32,
    pub title: String,
    pub done: bool,
    pub priority: Priority,
}

impl Todo {
    /// associated function — نقش constructor
    pub fn new(id: u32, title: String, priority: Priority) -> Self {
        Todo { id, title, done: false, priority }
    }

    /// علامت‌گذاری به‌عنوان انجام‌شده
    pub fn mark_done(&mut self) {
        self.done = true;
    }

    /// برچسب وضعیت برای نمایش
    pub fn status_mark(&self) -> &'static str {
        if self.done {
            "[x]"
        } else {
            "[ ]"
        }
    }
}

impl fmt::Display for Todo {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        write!(f, "{} #{} {}", self.status_mark(), self.id, self.title)
    }
}

/// فیلتر لیست
#[derive(Debug, Clone, Copy, PartialEq, Eq)]
pub enum Filter {
    /// همه
    All,
    /// فقط انجام‌نشده‌ها
    Pending,
    /// فقط انجام‌شده‌ها
    Done,
}

/// چاپ لیست با ANSI colors
pub fn print_todos(todos: &[Todo], all: bool, filter: Filter) {
    let selected: Vec<&Todo> = todos
        .iter()
        .filter(|t| match filter {
            Filter::All => all || !t.done,
            Filter::Pending => !t.done,
            Filter::Done => t.done,
        })
        .collect();

    // ANSI escape codes: رنگ‌ها — \x1b[...m
    const RESET: &str = "\x1b[0m";
    const GREEN: &str = "\x1b[32m";
    const YELLOW: &str = "\x1b[33m";
    const RED: &str = "\x1b[31m";
    const DIM: &str = "\x1b[2m";
    const BOLD: &str = "\x1b[1m";

    if selected.is_empty() {
        println!("{}هیچ کاری برای نمایش نیست{}", DIM, RESET);
        return;
    }

    let pending: usize = todos.iter().filter(|t| !t.done).count();
    println!("{}کارها{} — {} باز، {} انجام‌شده، {} کل\n", BOLD, RESET, pending, todos.len() - pending, todos.len());

    for t in selected {
        // وضعیت
        let (mark, mark_color) = if t.done {
            (t.status_mark(), GREEN)
        } else {
            (t.status_mark(), YELLOW)
        };
        // عنوان: انجام‌شده‌ها کم‌رنگ
        let title = if t.done {
            format!("{}{}{}", DIM, t.title, RESET)
        } else {
            t.title.clone()
        };
        // اولویت با رنگ
        let prio_color = match t.priority {
            Priority::High => RED,
            Priority::Medium => YELLOW,
            Priority::Low => DIM,
        };
        println!(
            " {}{}{} #{:>2} {} [{}{}{}]{}",
            mark_color, mark, RESET,
            t.id,
            title,
            prio_color, t.priority.label(), RESET,
            if t.done { "" } else { "" }
        );
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn new_todo_is_pending() {
        let t = Todo::new(1, "آزمون".into(), Priority::High);
        assert!(!t.done);
        assert_eq!(t.status_mark(), "[ ]");
    }

    #[test]
    fn mark_done_flips() {
        let mut t = Todo::new(2, "شستن ظرف".into(), Priority::Low);
        t.mark_done();
        assert!(t.done);
        assert_eq!(t.status_mark(), "[x]");
    }

    #[test]
    fn priority_parse_english_and_persian() {
        assert_eq!(Priority::parse("HIGH"), Some(Priority::High));
        assert_eq!(Priority::parse("متوسط"), Some(Priority::Medium));
        assert_eq!(Priority::parse("چرت"), None);
    }

    #[test]
    fn display_format() {
        let t = Todo::new(7, "خواندن فصل ۵".into(), Priority::Medium);
        assert_eq!(format!("{}", t), "[ ] #7 خواندن فصل ۵");
    }

    #[test]
    fn priority_json_roundtrip() {
        for p in [Priority::Low, Priority::Medium, Priority::High] {
            assert_eq!(Priority::from_json(p.to_json()), Some(p));
        }
    }
}
