// فصل ۱ — hello world بدون cargo
// کامپایل: rustc -A dead_code ch01_hello.rs && ./ch01_hello
fn main() {
    // ! یعنی println یک macro است نه تابع
    println!("سلام، دنیا!");

    // فرمت‌بندی: {} برای نمایش، {:?} برای دیباگ
    let name = "برنامه‌نویس";
    let year = 2025;
    println!("سلام {} در سال {}", name, year);
    println!("با فرمت نام‌دار: {name} سال {year}"); // interpolated string (Rust 2021)
    println!("عدد با ارقام جدا: {:>8.3}", 3.14159); // alignment + precision
    println!("باینری: {:b}, هگز: {:#x}, هشتایی: {:o}", 42, 255, 64);

    // متن فارسی هم اوکی است — چون Stringها UTF-8 هستند
    let msg = "راست راست بنویس!";
    println!("طول به بایت: {} — len() بایت می‌شمارد نه حرف", msg.len());
    println!("تعداد حروف: {}", msg.chars().count());
}
