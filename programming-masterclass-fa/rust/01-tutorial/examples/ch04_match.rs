// فصل ۴ — قدرت match: exhaustiveness، binding و guard
// rustc -A dead_code ch04_match.rs && ./ch04_match

#[derive(Debug)]
enum Message {
    Quit,
    Move { x: i32, y: i32 },
    Write(String),
    ChangeColor(u8, u8, u8),
}

fn describe(n: u8) -> &'static str {
    match n {
        0 => "صفر",
        1 | 2 | 3 => "کوچک",      // چند pattern با |
        4..=9 => "متوسط",          // بازهٔ inclusive
        10..=99 => "دو رقمی",
        _ => "بزرگ",               // wildcard — الزامی برای exhaustiveness
    }
}

fn main() {
    for n in [0u8, 2, 5, 42, 200] {
        println!("{} → {}", n, describe(n));
    }

    // match روی enum با binding داده‌ها
    let msgs = vec![
        Message::Quit,
        Message::Move { x: 3, y: -4 },
        Message::Write(String::from("سلام از داخل match")),
        Message::ChangeColor(20, 60, 120),
    ];
    for m in &msgs {
        match m {
            Message::Quit => println!("→ خروج"),
            Message::Move { x, y } => println!("→ حرکت به ({}, {})", x, y),
            // برای چاپ داده درون variant با {:?} از pattern binding استفاده کنیم:
            Message::Write(_) => println!("→ نوشتن: {:?}", m),
            Message::ChangeColor(r, g, b) => println!("→ رنگ RGB({},{},{})", r, g, b),
        }
    }

    // match guard — شرط اضافه روی pattern
    for n in [4, 7, 12, 15] {
        let label = match n {
            x if x % 2 == 0 => "زوج",
            x if x > 10 => "فرد بزرگ",
            _ => "فرد کوچک",
        };
        println!("{} → {}", n, label);
    }

    // @ binding — هم بازه و هم مقدار
    let n = 42;
    match n {
        d @ 10..=99 => println!("@ binding: عدد {} در بازهٔ دو رقمی", d),
        _ => {}
    }

    // match روی tuple — تشخیص موقعیت
    let point = (0, 7);
    match point {
        (0, 0) => println!("مبدأ"),
        (0, y) => println!("روی محور y در {}", y),
        (x, 0) => println!("روی محور x در {}", x),
        (x, y) => println!("نقطهٔ ({}, {})", x, y),
    }

    // match روی &str — پارسر کوچک
    let cmd = "add 5";
    let out = match cmd.split_once(' ') {
        Some(("add", n)) => format!("اضافه شد: {}", n),
        Some(("del", n)) => format!("حذف شد: {}", n),
        Some((other, _)) => format!("دستور ناشناخته: {}", other),
        None => String::from("بدون آرگومان"),
    };
    println!("{}", out);

    // match می‌تواند مقدار برگرداند — چون expression است
    let n = 5;
    let abs = match i32::from(n) {
        n if n < 0 => -n,
        n => n,
    };
    println!("قدرمطلق = {}", abs);
}
