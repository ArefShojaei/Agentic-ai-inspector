//! ذخیره‌سازی JSON — کاملاً دستی و آموزشی!
//!
//! چرا دستی؟ چون این پروژه عمداً بدون crate خارجی است و نوشتن یک JSON
//! سریالایزر کوچک، بهترین تمرین روی String، iteratorها، Result و ownership است.
//!
//! ساختار فایل ذخیره:
//! ```json
//! [ {"id":1,"title":"خرید نان","done":false,"priority":"low"}, ... ]
//! ```

use crate::todo::{Priority, Todo};
use crate::AppError;
use std::fs;
use std::path::{Path, PathBuf};

/// محل فایل داده
#[derive(Debug, Clone)]
pub struct Store {
    pub path: PathBuf,
}

impl Store {
    /// مسیر پیش‌فرض: `./todos.json` کنار جاری — یا TODORS_FILE محیطی
    pub fn default_path() -> PathBuf {
        if let Ok(p) = std::env::var("TODORS_FILE") {
            return PathBuf::from(p);
        }
        PathBuf::from("todos.json")
    }

    pub fn new(path: impl AsRef<Path>) -> Self {
        Store { path: path.as_ref().to_path_buf() }
    }

    /// store موقتی برای تست‌ها — فایل در tempdir سیستم
    #[cfg(test)]
    pub fn temp() -> Self {
        use std::sync::atomic::{AtomicU32, Ordering};
        static N: AtomicU32 = AtomicU32::new(0);
        let id = N.fetch_add(1, Ordering::SeqCst);
        let mut p = std::env::temp_dir();
        p.push(format!("todors-test-{}-{}.json", std::process::id(), id));
        Store { path: p }
    }
}

// ══════════════════════════════ سریال‌سازی ══════════════════════════════

/// escape رشته برای JSON — کاراکترهای خاص
fn json_escape(s: &str) -> String {
    let mut out = String::with_capacity(s.len() + 2);
    for ch in s.chars() {
        match ch {
            '"' => out.push_str("\\\""),
            '\\' => out.push_str("\\\\"),
            '\n' => out.push_str("\\n"),
            '\r' => out.push_str("\\r"),
            '\t' => out.push_str("\\t"),
            // کاراکترهای کنترلی < 0x20 به‌صورت \uXXXX
            c if (c as u32) < 0x20 => out.push_str(&format!("\\u{:04x}", c as u32)),
            c => out.push(c), // یونیکد (مثل فارسی) عادی می‌ماند — UTF-8 خود JSON است
        }
    }
    out
}

/// یک Todo → آبجکت JSON
fn todo_to_json(t: &Todo) -> String {
    format!(
        "{{\"id\":{},\"title\":\"{}\",\"done\":{},\"priority\":\"{}\"}}",
        t.id,
        json_escape(&t.title),
        t.done,
        t.priority.to_json()
    )
}

/// کل لیست → آرایهٔ JSON
pub fn serialize(todos: &[Todo]) -> String {
    let items: Vec<String> = todos.iter().map(todo_to_json).collect();
    format!("[{}]", items.join(","))
}

/// ذخیره در فایل — نوشتن اتمیک (اول tmp بعد rename) تا خرابی وسط کار رخ ندهد
pub fn save(store: &Store, todos: &[Todo]) -> Result<(), AppError> {
    let json = serialize(todos);
    let tmp = store.path.with_extension("json.tmp");
    fs::write(&tmp, json.as_bytes())?;
    fs::rename(&tmp, &store.path)?;
    Ok(())
}

// ══════════════════════════════ دی‌سریال‌سازی ══════════════════════════════

/// پارسر کوچک ما — position-محور روی بایت‌ها
///
/// آموزش: این یک «recursive descent» ساده است. pointer `pos` جلو می‌رود و
/// هر تابع بخش خودش را می‌خورد. همهٔ توابع Result برمی‌گردانند (فصل ۹).
struct Parser<'a> {
    bytes: &'a [u8],
    pos: usize,
}

impl<'a> Parser<'a> {
    fn new(s: &'a str) -> Self {
        Parser { bytes: s.as_bytes(), pos: 0 }
    }

    fn err<T>(&self, what: &str) -> Result<T, AppError> {
        Err(AppError::Corrupted(format!("{} (در بایت {})", what, self.pos)))
    }

    fn peek(&self) -> Option<u8> {
        self.bytes.get(self.pos).copied()
    }

    fn bump(&mut self) -> Option<u8> {
        let b = self.peek();
        if b.is_some() {
            self.pos += 1;
        }
        b
    }

    /// رد کردن فاصله‌ها
    fn skip_ws(&mut self) {
        while matches!(self.peek(), Some(b' ') | Some(b'\n') | Some(b'\t') | Some(b'\r')) {
            self.pos += 1;
        }
    }

    fn expect(&mut self, b: u8) -> Result<(), AppError> {
        if self.peek() == Some(b) {
            self.pos += 1;
            Ok(())
        } else {
            self.err(&format!("«{}» انتظار می‌رفت", b as char))
        }
    }

    /// خواندن یک رشتهٔ JSON (با escape handling)
    fn read_string(&mut self) -> Result<String, AppError> {
        self.expect(b'"')?;
        let mut out = String::new();
        loop {
            match self.bump() {
                None => return self.err("رشته تمام‌نشده (EOF)"),
                Some(b'"') => return Ok(out), // پایان رشته
                Some(b'\\') => {
                    // escape sequence
                    match self.bump() {
                        Some(b'"') => out.push('"'),
                        Some(b'\\') => out.push('\\'),
                        Some(b'/') => out.push('/'),
                        Some(b'n') => out.push('\n'),
                        Some(b't') => out.push('\t'),
                        Some(b'r') => out.push('\r'),
                        Some(b'b') => out.push('\u{0008}'),
                        Some(b'f') => out.push('\u{000C}'),
                        Some(b'u') => {
                            // ۴ رقم هگز → codepoint
                            let mut code = 0u32;
                            for _ in 0..4 {
                                let hex = self.bump().ok_or_else(|| {
                                    AppError::Corrupted("\\u ناقص".into())
                                })?;
                                let d = (hex as char).to_digit(16).ok_or_else(|| {
                                    AppError::Corrupted("رقم هگز نامعتبر".into())
                                })?;
                                code = code * 16 + d;
                            }
                            // سادگی: surrogate pairها را هندل نمی‌کنیم (تولید خودمان هرگز نمی‌سازد)
                            out.push(char::from_u32(code).ok_or_else(|| {
                                AppError::Corrupted("codepoint نامعتبر".into())
                            })?);
                        }
                        _ => return self.err("escape ناشناخته"),
                    }
                }
                Some(byte) => {
                    // بایت عادی — چون ورودی UTF-8 است، byteها را جمع می‌کنیم
                    // و در پایان از UTF-8 استخراج می‌کنیم؛ ساده‌ترین راه: push_raw
                    // (فقط کاراکترهای ASCII اینجا امن‌اند؛ برای بقیه از utf8 بخوانیم)
                    if byte < 0x80 {
                        out.push(byte as char);
                    } else {
                        // find utf-8 char boundary و جمع‌کردن همه‌ی بایت‌های این کاراکتر
                        let start = self.pos - 1;
                        let len = utf8_len(byte);
                        let end = start + len;
                        if end > self.bytes.len() {
                            return self.err("UTF-8 ناقص");
                        }
                        let s = std::str::from_utf8(&self.bytes[start..end])
                            .map_err(|_| AppError::Corrupted("UTF-8 نامعتبر".into()))?;
                        out.push_str(s);
                        self.pos = end;
                    }
                }
            }
        }
    }

    /// خواندن یک literal مثل true/false/null یا عدد
    fn read_literal(&mut self) -> Result<String, AppError> {
        let start = self.pos;
        while let Some(b) = self.peek() {
            if b.is_ascii_alphanumeric() || b == b'-' || b == b'+' || b == b'.' {
                self.pos += 1;
            } else {
                break;
            }
        }
        if start == self.pos {
            return self.err("literal خالی");
        }
        // convert bytes to str — ASCII اینجا امن است
        Ok(String::from_utf8_lossy(&self.bytes[start..self.pos]).into_owned())
    }

    /// خواندن یک آبجکت Todo
    fn read_todo(&mut self) -> Result<Todo, AppError> {
        self.skip_ws();
        self.expect(b'{')?;
        let mut id: Option<u32> = None;
        let mut title: Option<String> = None;
        let mut done: Option<bool> = None;
        let mut priority: Option<Priority> = None;

        loop {
            self.skip_ws();
            if self.peek() == Some(b'}') {
                self.pos += 1;
                break;
            }
            // کلید
            self.skip_ws();
            let key = self.read_string()?;
            self.skip_ws();
            self.expect(b':')?;
            self.skip_ws();
            // مقدار
            match key.as_str() {
                "id" => {
                    let lit = self.read_literal()?;
                    id = Some(lit.parse().map_err(|_| AppError::Corrupted("id عدد نیست".into()))?);
                }
                "title" => title = Some(self.read_string()?),
                "done" => {
                    let lit = self.read_literal()?;
                    done = Some(match lit.as_str() {
                        "true" => true,
                        "false" => false,
                        _ => return self.err("done باید true/false باشد"),
                    });
                }
                "priority" => {
                    let lit = self.read_string()?;
                    priority = Some(
                        Priority::from_json(&lit)
                            .ok_or_else(|| AppError::Corrupted("priority نامعتبر".into()))?,
                    );
                }
                other => {
                    // فیلد ناشناخته — برای forward-compatibility ردش می‌کنیم (skip value)
                    let _ = other;
                    self.skip_value()?;
                }
            }
            self.skip_ws();
            // ویرگول یا بستن
            if self.peek() == Some(b',') {
                self.pos += 1;
            }
        }

        // همهٔ فیلدهای اجباری باید آمده باشند — با Option ترکیب کردیم
        Ok(Todo {
            id: id.ok_or_else(|| AppError::Corrupted("فیلد id ندارد".into()))?,
            title: title.ok_or_else(|| AppError::Corrupted("فیلد title ندارد".into()))?,
            done: done.ok_or_else(|| AppError::Corrupted("فیلد done ندارد".into()))?,
            priority: priority.ok_or_else(|| AppError::Corrupted("فیلد priority ندارد".into()))?,
        })
    }

    /// رد کردن یک مقدار ناشناخته (برای فیلدهای جدید)
    fn skip_value(&mut self) -> Result<(), AppError> {
        self.skip_ws();
        match self.peek() {
            Some(b'"') => {
                let _ = self.read_string()?;
            }
            Some(b'{') | Some(b'[') => {
                // عمق‌شماری ساده
                let open = self.bump().unwrap();
                let close = if open == b'{' { b'}' } else { b']' };
                let mut depth = 1;
                while depth > 0 {
                    match self.bump() {
                        None => return self.err("ساختار ناتمام"),
                        Some(b) if b == open => depth += 1,
                        Some(b) if b == close => depth -= 1,
                        Some(b'"') => {
                            let _ = self.read_string()?;
                        }
                        _ => {}
                    }
                }
            }
            _ => {
                let _ = self.read_literal()?;
            }
        }
        Ok(())
    }
}

/// طول یک کاراکتر UTF-8 از بایت اولش
fn utf8_len(first: u8) -> usize {
    if first < 0x80 {
        1
    } else if first < 0xE0 {
        2
    } else if first < 0xF0 {
        3
    } else {
        4
    }
}

/// متن → لیست Todo
pub fn deserialize(json: &str) -> Result<Vec<Todo>, AppError> {
    let mut p = Parser::new(json);
    p.skip_ws();
    // فایل خالی = لیست خالی (اولین اجرا)
    if p.peek().is_none() {
        return Ok(Vec::new());
    }
    p.expect(b'[')?;
    let mut todos = Vec::new();
    loop {
        p.skip_ws();
        if p.peek() == Some(b']') {
            break; // پایان آرایه — pos دیگر مهم نیست
        }
        todos.push(p.read_todo()?);
        p.skip_ws();
        if p.peek() == Some(b',') {
            p.pos += 1;
        } else if p.peek() == Some(b']') {
            break; // آخرین عنصر بدون ویرگول
        } else {
            return p.err("«,» یا «]» انتظار می‌رفت");
        }
    }
    Ok(todos)
}

/// بارگذاری از فایل — اگر فایل نبود، لیست خالی (اولین اجرا)
pub fn load(store: &Store) -> Result<Vec<Todo>, AppError> {
    match fs::read_to_string(&store.path) {
        Ok(text) => deserialize(&text),
        Err(e) if e.kind() == std::io::ErrorKind::NotFound => Ok(Vec::new()),
        Err(e) => Err(AppError::Io(e)),
    }
}

#[cfg(test)]
mod tests {
    use super::*;

    fn t() -> Vec<Todo> {
        vec![
            Todo::new(1, "یادگیری \"borrow\" و lifetime".into(), Priority::High),
            Todo::new(2, "خطِ\nدوم".into(), Priority::Low),
            Todo::new(3, "emoji 🦀 تست".into(), Priority::Medium),
        ]
    }

    #[test]
    fn escape_handles_specials() {
        assert_eq!(json_escape("a\"b\\c"), "a\\\"b\\\\c");
        assert_eq!(json_escape("tab\there"), "tab\\there");
        assert_eq!(json_escape("فارسی"), "فارسی"); // یونیکد دست‌نخورده
    }

    #[test]
    fn roundtrip_full() {
        let todos = t();
        let json = serialize(&todos);
        let back = deserialize(&json).unwrap();
        assert_eq!(todos, back);
    }

    #[test]
    fn roundtrip_empty_list() {
        let json = serialize(&[]);
        assert_eq!(json, "[]");
        assert_eq!(deserialize(&json).unwrap(), Vec::<Todo>::new());
    }

    #[test]
    fn empty_input_is_empty_list() {
        assert_eq!(deserialize("").unwrap(), Vec::<Todo>::new());
    }

    #[test]
    fn corrupted_json_is_error() {
        assert!(deserialize("[{\"id\":1}]").is_err()); // فیلد title ندارد
        assert!(deserialize("[not json").is_err());
        assert!(deserialize("[{\"id\":1,\"title\":\"x\"}]").is_err()); // done ندارد
    }

    #[test]
    fn unicode_and_escapes_survive() {
        let todos = t();
        let json = serialize(&todos);
        assert!(json.contains("\\\"borrow\\\"")); // quoteها escape شده‌اند
        let back = deserialize(&json).unwrap();
        assert_eq!(back[0].title, "یادگیری \"borrow\" و lifetime");
        assert_eq!(back[1].title, "خطِ\nدوم");
        assert_eq!(back[2].title, "emoji 🦀 تست");
    }

    #[test]
    fn save_and_load_file_roundtrip() {
        let store = Store::temp();
        let todos = t();
        save(&store, &todos).unwrap();
        let loaded = load(&store).unwrap();
        assert_eq!(todos, loaded);
        // cleanup
        let _ = std::fs::remove_file(&store.path);
    }

    #[test]
    fn load_missing_file_gives_empty() {
        let store = Store::new("/path/that/does/not/exist.json");
        assert_eq!(load(&store).unwrap(), Vec::<Todo>::new());
    }

    #[test]
    fn unknown_fields_are_skipped() {
        let json = r#"[{"id":1,"title":"x","done":false,"priority":"low","extra":"ignored","num":42}]"#;
        let todos = deserialize(json).unwrap();
        assert_eq!(todos.len(), 1);
        assert_eq!(todos[0].title, "x");
    }

    #[test]
    fn atomic_save_leaves_no_tmp() {
        let store = Store::temp();
        save(&store, &[]).unwrap();
        assert!(!store.path.with_extension("json.tmp").exists());
        let _ = std::fs::remove_file(&store.path);
    }
}
