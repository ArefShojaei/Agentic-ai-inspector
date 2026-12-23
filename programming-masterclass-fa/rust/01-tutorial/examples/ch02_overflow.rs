// فصل ۲ — رفتار integer overflow در debug و متدهای صریح
// rustc -A dead_code ch02_overflow.rs && ./ch02_overflow
// توجه: اگر این را با --release بسازید، wrapping_add همان نتیجه را دارد؛
// ولی عملیات + ساده در release بدون panic می‌wrap و در debug panic می‌کند.
fn main() {
    let a: u8 = 250;

    // این خط اگر باز شود، در build دیباگ panic می‌کند:
    // let b = a + 10;   // attempt to add with overflow
    // برای دیدن خطا، کامنت را باز کنید و برنامه را اجرا کنید.
    println!("a = {}", a);

    // رفتار صریح و امن — همیشه توصیه‌شده:
    println!("checked_add(10)  = {:?}", a.checked_add(10));     // None چون سرریز می‌شود
    println!("checked_add(5)   = {:?}", a.checked_add(5));      // Some(255)
    println!("saturating_add(10) = {}", a.saturating_add(10));  // 255 — قفل در سقف
    println!("wrapping_add(10)   = {}", a.wrapping_add(10));    // 4 — wrap دو مکملی
    let (v, overflowed) = a.overflowing_add(10);
    println!("overflowing_add(10) = ({}, {})", v, overflowed);  // (4, true)

    // نمایش بیت‌ها برای فهم wrap:
    println!("250 در باینری: {:08b}", a);
    println!("(250 + 10) mod 256 = {}", (250u32 + 10) % 256);

    // اعداد منفی و مرزها:
    println!("i8_MIN = {}, i8_MAX = {}", i8::MIN, i8::MAX);
    println!("3i32.checked_div(0) = {:?}", 3i32.checked_div(0)); // None — تقسیم بر صفر
}
