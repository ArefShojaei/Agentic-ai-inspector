// فصل ۲ — متغیرها، mutability و shadowing
// rustc -A dead_code ch02_variables.rs && ./ch02_variables
fn main() {
    // immutable پیش‌فرض
    let x = 5;
    println!("x = {}", x);

    let mut y = 10; // فقط با mut قابل تغییر
    y += 5;
    println!("y = {}", y);

    // shadowing — binding جدید، حتی با نوع جدید
    let n = "42"; // &str
    let n: i32 = n.trim().parse().unwrap(); // shadow با نوع i32
    let n = n * 2; // باز shadow — فقط عدد
    println!("n بعد از دو بار shadow = {}", n);

    // const — کامپایل‌تایم، نوع صریح
    const MAX_USERS: u32 = 1000;
    println!("MAX_USERS = {}", MAX_USERS);

    // static — یک جای ثابت حافظه، lifetime = 'static
    static APP_NAME: &str = "Rust Tutorial";
    println!("APP_NAME = {}", APP_NAME);

    // char یونیکد — ۴ بایت
    let persian = 'ش';
    let emoji = '🦀';
    println!("char فارسی = {}، emoji = {}، سایز char = {} بایت", persian, emoji, std::mem::size_of::<char>());

    // بازه‌ها (Range) — پرکاربرد در حلقه‌ها
    let r = 1..=5; // inclusive
    println!("مجموع ۱..=۵ = {}", r.sum::<i32>());
}
