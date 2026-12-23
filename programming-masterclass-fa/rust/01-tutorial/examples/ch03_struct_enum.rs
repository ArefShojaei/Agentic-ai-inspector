// فصل ۳ — struct و enum
// rustc -A dead_code ch03_struct_enum.rs && ./ch03_struct_enum

// struct با فیلدهای نام‌دار
#[derive(Debug)] // لازم برای {:?}
struct User {
    name: String,
    email: String,
    active: bool,
    login_count: u64,
}

// tuple struct — مفید برای newtype و مدل‌سازی داده‌ای ساده
struct Rgb(u8, u8, u8);

// unit struct — بدون داده؛ برای marker trait
struct LoggedIn;

// enum با variantهای حمل‌کنندهٔ داده
enum Shape {
    Circle { radius: f64 },
    Rect { w: f64, h: f64 },
    Triangle(f64, f64, f64),
}
// Option خود Rust چنین چیزی است:
// enum Option<T> { Some(T), None }

fn area(s: &Shape) -> f64 {
    use std::f64::consts::PI;
    match s {
        // destructuring struct-like variant
        Shape::Circle { radius } => PI * radius * radius,
        Shape::Rect { w, h } => w * h,
        // destructuring tuple variant
        Shape::Triangle(a, b, c) => {
            let p = (a + b + c) / 2.0;
            (p * (p - a) * (p - b) * (p - c)).sqrt() // فرمول هرون
        }
    }
}

fn main() {
    let mut u = User {
        name: String::from("مریم"),
        email: String::from("m@example.com"),
        active: true,
        login_count: 0,
    };
    u.login_count += 1;
    println!("کاربر {:?} با {} ورود", u.name, u.login_count);
    println!("کل struct با دیباگ: {:?}", u);

    // struct update syntax — بقیهٔ فیلدها از u (فیلدهای غیر Copy منتقل می‌شوند!)
    let u2 = User {
        email: String::from("new@example.com"),
        ..u
    };
    // println!("{:?}", u); // خطا: u.name به u2 منتقل (move) شد — بقیه فیلدها borrow error می‌دهند
    println!("u2: {} <{}>", u2.name, u2.email);

    let red = Rgb(255, 0, 0);
    println!("قرمز: ({}, {}, {})", red.0, red.1, red.2);
    let _marker = LoggedIn; // فقط نوعش مهم است

    // enum و match — هم‌راهِ هم
    let shapes = vec![
        Shape::Circle { radius: 1.0 },
        Shape::Rect { w: 3.0, h: 4.0 },
        Shape::Triangle(3.0, 4.0, 5.0),
    ];
    for (i, s) in shapes.iter().enumerate() {
        println!("مساحت شکل {}: {:.3}", i + 1, area(s));
    }

    // Option در عمل:
    let maybe: Option<i32> = Some(7);
    let none: Option<i32> = None;
    println!("maybe = {:?}، none = {:?}", maybe, none);
    println!("maybe + 1 = {:?}", maybe.map(|x| x + 1));
    println!("none.unwrap_or(0) = {}", none.unwrap_or(0));
}
