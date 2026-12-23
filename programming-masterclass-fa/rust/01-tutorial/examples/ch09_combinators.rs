// فصل ۹ — combinatorsهای Result و Option: کد بدون match
// rustc -A dead_code ch09_combinators.rs && ./ch09_combinators

fn parse(s: &str) -> Option<i32> {
    s.trim().parse::<i32>().ok() // Result → Option با discard خطا
}

fn main() {
    // map / map_err
    let r: Result<i32, &str> = Ok(2);
    println!("map: {:?}", r.map(|x| x * 10));
    let e: Result<i32, &str> = Err("خطا");
    println!("map_err: {:?}", e.map_err(|err| format!("پیاده‌شده: {}", err)));

    // and_then (flat_map) — زنجیرهٔ عملیات نتیجه‌محور:
    let result = parse("5")
        .and_then(|n| if n > 0 { Some(n * 2) } else { None })
        .and_then(|n| if n < 100 { Some(n + 1) } else { None });
    println!("and_then chain: {:?}", result);

    // or / or_else — fallback:
    let a: Result<i32, &str> = Err("اولی خطا");
    let b: Result<i32, &str> = Ok(10);
    println!("a.or(b) = {:?}", a.or(b));
    println!("or_else = {:?}", a.or_else(|e| {
        eprintln!("(log) {}", e);
        Ok::<i32, &str>(0)
    }));

    // unwrap خانواده:
    let x: Result<i32, &str> = Err("بوم!");
    // x.unwrap();              // panic: called `Result::unwrap()` on an `Err` value
    // x.expect("باید اوکی بود"); // panic با پیام دلخواه
    println!("unwrap_or(99) = {}", x.unwrap_or(99));
    println!("unwrap_or_default = {}", x.unwrap_or_default());
    println!("unwrap_or_else = {}", x.unwrap_or_else(|e| e.len() as i32));

    // ok / err — تبدیل به Option:
    println!("ok(): {:?}", x.ok());
    println!("err(): {:?}", x.err());

    // الگوی collect روی Result<Vec, E> — «همه یا هیچ»:
    let inputs = ["1", "2", "3", "x"];
    let all: Result<Vec<i32>, _> = inputs.iter().map(|s| s.parse::<i32>()).collect();
    println!("collect با خطا: {:?}", all);
    let good = ["1", "2", "3"];
    let all_ok: Result<Vec<i32>, _> = good.iter().map(|s| s.parse::<i32>()).collect();
    println!("collect بدون خطا: {:?}", all_ok);

    // transposing Option<Result> → Result<Option>:
    let nested: Option<Result<i32, &str>> = Some(Ok(5));
    println!("transpose: {:?}", nested.transpose());

    // flatten:
    let n: Option<Option<i32>> = Some(Some(3));
    println!("flatten: {:?}", n.flatten());

    // zip (Rust 1.46+):
    let p: Option<i32> = Some(1);
    let q: Option<char> = Some('a');
    println!("zip: {:?}", p.zip(q));
}
