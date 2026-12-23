// فصل ۱ — نمای یک پروژهٔ cargo کوچک (بدون cargo کامپایل می‌شود، اما ساختارِ یک crate واقعی را نشان می‌دهد)
// کامپایل: rustc -A dead_code ch01_cargo_demo.rs && ./ch01_cargo_demo
// در پروژهٔ واقعی: cargo new demo && cargo run

mod math { // یک module داخلی — در پروژهٔ واقعی: src/math.rs
    // pub یعنی از بیرون module قابل دسترسی
    pub fn add(a: i32, b: i32) -> i32 {
        a + b
    }
    pub fn fib(n: u32) -> u64 {
        // match با exhaustiveness — فصل ۴
        match n {
            0 => 0,
            1 => 1,
            _ => fib(n - 1) + fib(n - 2), // recursion
        }
    }
}

fn main() {
    println!("add(2, 3) = {}", math::add(2, 3)); // مسیر با ::
    println!("fib(10)  = {}", math::fib(10));

    // استفاده از std بدون use — مسیر کامل
    let now_secs = std::time::SystemTime::now()
        .duration_since(std::time::UNIX_EPOCH)
        .expect("ساعت سیستم قبل از epoch است؟!");
    println!("ثانیه‌های سپری‌شده از epoch: {}", now_secs.as_secs());

    // تست درجا — در پروژهٔ cargo با cargo test اجرا می‌شود
    #[cfg(test)] // فقط در build تستی کامپایل می‌شود
    mod tests {
        use super::math;
        #[test]
        fn add_works() {
            assert_eq!(math::add(2, 2), 4);
        }
    }
}
