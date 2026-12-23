// فصل ۹ — عملگر ? و error propagation
// rustc -A dead_code ch09_question.rs && ./ch09_question
// این فایل دو تکنیک اصلی را نشان می‌دهد: ? و Box<dyn Error>

use std::fmt;
use std::fs;

#[derive(Debug)]
enum ConfigError {
    Io(std::io::Error),
    Parse(std::num::ParseIntError),
    Empty,
}

// Display برای چاپ خوش‌فرم
impl fmt::Display for ConfigError {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        match self {
            ConfigError::Io(e) => write!(f, "خطای IO: {}", e),
            ConfigError::Parse(e) => write!(f, "خطای تبدیل عدد: {}", e),
            ConfigError::Empty => write!(f, "فایل خالی است"),
        }
    }
}

// From → به ? اجازه می‌دهد خطاها را خودکار تبدیل کند:
impl From<std::io::Error> for ConfigError {
    fn from(e: std::io::Error) -> Self {
        ConfigError::Io(e)
    }
}
impl From<std::num::ParseIntError> for ConfigError {
    fn from(e: std::num::ParseIntError) -> Self {
        ConfigError::Parse(e)
    }
}

// نسخهٔ بدون ? — طولانی و پر از noise:
fn read_config_verbose(path: &str) -> Result<u32, ConfigError> {
    let content = match fs::read_to_string(path) {
        Ok(c) => c,
        Err(e) => return Err(ConfigError::Io(e)),
    };
    let first = match content.lines().next() {
        Some(l) => l,
        None => return Err(ConfigError::Empty),
    };
    let n = match first.trim().parse::<u32>() {
        Ok(n) => n,
        Err(e) => return Err(ConfigError::Parse(e)),
    };
    Ok(n * 2)
}

// نسخهٔ با ? — همین منطق در ۵ خط:
fn read_config(path: &str) -> Result<u32, ConfigError> {
    let content = fs::read_to_string(path)?; // io::Error → ConfigError خودکار
    let first = content.lines().next().ok_or(ConfigError::Empty)?;
    let n = first.trim().parse::<u32>()?;
    Ok(n * 2)
}

fn main() -> Result<(), Box<dyn std::error::Error>> {
    // main می‌تواند Result برگرداند — یعنی ? آزادانه!
    println!("نسخهٔ verbose: {:?}", read_config_verbose("/etc/hostname"));
    println!("نسخهٔ ?:      {:?}", read_config("/etc/hostname"));

    // فایل وجود ندارد → خطا propagate می‌شود:
    match read_config("/فایل/غیر/موجود") {
        Ok(n) => println!("n = {}", n),
        Err(e) => println!("خطا (expected): {}", e),
    }

    // ? با Option هم کار می‌کند — در توابع Option:
    fn first_word_len(s: &str) -> Option<usize> {
        Some(s.split_whitespace().next()?.len())
    }
    println!("{:?}", first_word_len("سلام دنیا"));
    println!("{:?}", first_word_len(""));

    // ترکیب Option و Result با ok_or:
    let maybe: Option<i32> = None;
    let res: Result<i32, &str> = maybe.ok_or("مقداری نبود");
    println!("{:?}", res);

    // Box<dyn Error> — نوع خطای «هرچیزی» برای main:
    let n: i32 = "42".parse()?; // ParseIntError → Box خودکار (From)
    println!("parse با ? در main = {}", n);

    println!("برنامه بدون خطا تمام شد.");
    Ok(())
}
