//! تاریخچهٔ فرمان‌ها — ذخیره در فایل `~/.rush_history`
//!
//! طراحی: یک global با RwLock (چون REPL تک‌ترد است، Mutex/OnceLock ساده کافی است؛
//! `OnceLock` برای مقدار global ایمن است — فصل ۱۱ و ۱۲ را ببینید).

use std::path::PathBuf;
use std::sync::Mutex;

/// state سراسری: (تاریخچه، کد خروج آخرین فرمان)
struct HistoryState {
    entries: Vec<String>,
    last_status: i32,
}

static STATE: Mutex<Option<HistoryState>> = Mutex::new(None);

/// مقداردهی اولیه: بارگذاری از فایل
pub fn init() {
    let mut guard = STATE.lock().unwrap_or_else(|e| e.into_inner());
    if guard.is_some() {
        return;
    }
    let entries = load_file();
    *guard = Some(HistoryState { entries, last_status: 0 });
}

/// مسیر فایل تاریخچه — $RUSH_HISTORY یا ~/.rush_history
fn history_path() -> PathBuf {
    if let Ok(p) = std::env::var("RUSH_HISTORY") {
        return PathBuf::from(p);
    }
    let home = std::env::var("HOME").unwrap_or_else(|_| ".".into());
    PathBuf::from(home).join(".rush_history")
}

/// بارگذاری — خط‌های خالی رد می‌شوند
fn load_file() -> Vec<String> {
    std::fs::read_to_string(history_path())
        .map(|text| text.lines().filter(|l| !l.trim().is_empty()).map(String::from).collect())
        .unwrap_or_default()
}

/// افزودن یک خط (تکرارِ پشت‌سرهمِ همان خط اضافه نمی‌شود — مثل bash)
pub fn push(line: &str) {
    let mut guard = STATE.lock().unwrap_or_else(|e| e.into_inner());
    if let Some(state) = guard.as_mut() {
        // آخرین ورود همان بود؟ رد کن
        if state.entries.last().map(String::as_str) == Some(line) {
            return;
        }
        state.entries.push(line.to_string());
        // سقف ۱۰۰۰ ورود
        if state.entries.len() > 1000 {
            let overflow = state.entries.len() - 1000;
            state.entries.drain(0..overflow);
        }
    }
}

/// خروجی: نمایش یک کپی
pub fn entries() -> Vec<String> {
    let guard = STATE.lock().unwrap_or_else(|e| e.into_inner());
    guard.as_ref().map(|s| s.entries.clone()).unwrap_or_default()
}

/// ثبت کد خروج آخرین فرمان (برای $?)
pub fn set_last_status(code: i32) {
    let mut guard = STATE.lock().unwrap_or_else(|e| e.into_inner());
    if let Some(state) = guard.as_mut() {
        state.last_status = code;
    }
}

/// خواندن کد خروج آخرین فرمان
pub fn last_status() -> i32 {
    let guard = STATE.lock().unwrap_or_else(|e| e.into_inner());
    guard.as_ref().map(|s| s.last_status).unwrap_or(0)
}

/// ذخیرهٔ نهایی در فایل
pub fn save() {
    let entries = entries();
    if entries.is_empty() {
        return;
    }
    let mut text = entries.join("\n");
    text.push('\n');
    if let Err(e) = std::fs::write(history_path(), text) {
        eprintln!("rush: ذخیرهٔ تاریخچه شکست خورد: {}", e);
    }
}

/// پاک‌کردن state (برای تست)
#[cfg(test)]
pub fn reset_for_test() {
    let mut guard = STATE.lock().unwrap_or_else(|e| e.into_inner());
    *guard = Some(HistoryState { entries: Vec::new(), last_status: 0 });
}

#[cfg(test)]
mod tests {
    use super::*;

    #[test]
    fn push_dedupes_consecutive() {
        reset_for_test();
        push("ls");
        push("ls");
        push("cat");
        push("cat");
        assert_eq!(entries(), vec!["ls".to_string(), "cat".to_string()]);
    }

    #[test]
    fn last_status_roundtrip() {
        reset_for_test();
        set_last_status(42);
        assert_eq!(last_status(), 42);
        set_last_status(0);
        assert_eq!(last_status(), 0);
    }

    #[test]
    fn push_cap_1000() {
        reset_for_test();
        for i in 0..1005 {
            push(&format!("cmd-{}", i % 50)); // dedupe تکرار پشت‌سرهم را رد می‌کند…
        }
        // چون پشت‌سرهم تکراری نمی‌شود، ۱۰۰۵ ورود هم‌تداخل ندارد
        let n = entries().len();
        assert!(n <= 1000, "سقف نقض شد: {}", n);
    }
}
