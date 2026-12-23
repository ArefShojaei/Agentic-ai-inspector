// فصل ۹ — مدل خطا: panic! در برابر Result
// rustc -A dead_code ch09_result.rs && ./ch09_result

#[derive(Debug, Clone)]
enum AppError {
    NotFound(String),
    InvalidInput(String),
}

// پیاده‌سازی Display برای خطا — مثل کتابخانه‌های واقعی
impl std::fmt::Display for AppError {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        match self {
            AppError::NotFound(what) => write!(f, "پیدا نشد: {}", what),
            AppError::InvalidInput(what) => write!(f, "ورودی نامعتبر: {}", what),
        }
    }
}

fn find_user(id: u32) -> Result<String, AppError> {
    if id == 1 {
        Ok(String::from("مدیر سیستم"))
    } else if id > 100 {
        // عدد بزرگ → اشتباه منطقی برنامه است؛ ولی اینجا فقط شبیه‌سازی می‌کنیم
        panic!("شناسهٔ {} غیرممکن است — bug در کد", id);
    } else {
        Err(AppError::NotFound(format!("کاربر {}", id)))
    }
}

fn parse_age(s: &str) -> Result<u8, AppError> {
    let n: u32 = s
        .trim()
        .parse()
        .map_err(|e| AppError::InvalidInput(format!("{} ({})", s, e)))?;
    if n > 150 {
        Err(AppError::InvalidInput(String::from("سن خیلی بزرگ")))
    } else {
        Ok(n as u8)
    }
}

fn main() {
    // Result را match کنیم — کامپایلر اجازهٔ فراموشی نمی‌دهد:
    match find_user(1) {
        Ok(name) => println!("پیدا شد: {}", name),
        Err(e) => println!("خطا: {}", e),
    }
    match find_user(5) {
        Ok(name) => println!("پیدا شد: {}", name),
        Err(e) => println!("خطا: {}", e),
    }

    // متدهای پرکاربرد:
    let r: Result<i32, AppError> = Ok(9);
    println!("unwrap_or(0) = {}", r.clone().unwrap_or(0));
    println!("map(|x| x*2) = {:?}", r.clone().map(|x| x * 2));
    println!("ok() = {:?}، err() = {:?}", r.clone().ok(), r.err());

    let e: Result<i32, AppError> = Err(AppError::InvalidInput(String::from("تست")));
    println!("unwrap_or_default = {}", e.clone().unwrap_or_default());
    println!("map_err (تبدیل خطا) = {:?}", e.map_err(|err| err.to_string()).map_err(AppError::InvalidInput));

    // parse_age با خطای واقعی:
    for input in ["42", " 17 ", "abc", "200"] {
        match parse_age(input) {
            Ok(age) => println!("سن معتبر: {}", age),
            Err(err) => println!("مشکل «{}»: {}", input, err),
        }
    }

    // backtrace فعال: RUST_BACKTRACE=1 ./ch09_result
    // (در این برنامه panic نداریم مگر id > 100 — این را امتحان کنید)
    // let _ = find_user(500); // این panic می‌کند با backtrace در دسترس
    println!("پایان برنامه — همهٔ خطاها هندل شدند.");
}
