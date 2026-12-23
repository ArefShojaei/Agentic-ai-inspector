// فصل ۴ — loop، break با مقدار و labelها
// rustc -A dead_code ch04_loops.rs && ./ch04_loops
fn main() {
    // loop که مقدار برمی‌گرداند — کم‌نظیر!
    let mut counter = 0;
    let result = loop {
        counter += 1;
        if counter == 10 {
            break counter * 2; // break با مقدار → خروجیِ loop
        }
    };
    println!("نتیجهٔ loop = {} (شمارنده = {})", result, counter);

    // while ساده
    let mut n = 1;
    while n < 100 {
        n *= 2;
    }
    println!("اولین توان ۲ بعد از ۱۰۰: {}", n);

    // label برای کنترل حلقه‌های تودرتو
    let mut found = (0, 0);
    'outer: for i in 1..=10 {
        for j in 1..=10 {
            if i * j == 42 {
                found = (i, j);
                break 'outer; // از «هر دو» حلقه خارج شو
            }
        }
    }
    println!("{} × {} = 42", found.0, found.1);

    // continue با label
    let mut printed = 0;
    'rows: for i in 0..5 {
        if i == 0 {
            continue 'rows;
        }
        for j in 0..5 {
            if j > i {
                continue 'rows; // برو ردیف بعدی
            }
            print!("({},{}) ", i, j);
            printed += 1;
        }
        println!();
    }
    println!("تعداد سلول چاپ‌شده = {}", printed);

    // for روی انواع مختلف iterator
    let v = vec![1, 2, 3];
    for x in &v {
        print!("{} ", x); // borrow — v زنده می‌ماند
    }
    println!();
    for x in v {
        print!("{} ", x); // ownership — v مصرف می‌شود
    }
    println!(" (v دیگر قابل استفاده نیست)");
}
