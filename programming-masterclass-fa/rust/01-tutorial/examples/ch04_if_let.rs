// فصل ۴ — if let / while let / let else
// rustc -A dead_code ch04_if_let.rs && ./ch04_if_let
fn main() {
    let maybe: Option<i32> = Some(12);

    // if let — وقتی فقط یک حالت مهم است
    if let Some(v) = maybe {
        println!("مقدار داریم: {}", v);
    } else {
        println!("هیچی نیست");
    }

    // مقایسه با match — کوتاه‌تر ولی فقط برای یک pattern
    match maybe {
        Some(v) => println!("(با match) مقدار: {}", v),
        None => {}
    }

    // while let — تا وقتی pattern بخورد ادامه بده
    let mut stack: Vec<&str> = vec!["سوم", "دوم", "اول"];
    while let Some(top) = stack.pop() {
        println!("pop: {}", top);
    }
    println!("stack بعد از while let: {:?}", stack); // خالی

    // if let با Result
    let parsed: Result<i32, _> = "abc".parse::<i32>();
    if let Ok(n) = parsed {
        println!("عدد: {}", n);
    } else if let Err(e) = parsed {
        println!("خطای parse: {}", e);
    }

    // let else (Rust 1.65+) — الگوی «early exit»
    let text = Some("سلام");
    let t = match text {
        Some(t) => t,
        None => return, // در main هم return کار می‌کند
    };
    println!("بعد از let-else معادل: {}", t);

    // زنجیره‌سازی Option با combinators (بدون match)
    let config: Option<&str> = Some("8080");
    let port = config.and_then(|p| p.parse::<u16>().ok()).unwrap_or(80);
    println!("port = {}", port);
}
