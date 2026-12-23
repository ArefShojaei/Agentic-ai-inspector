// فصل ۲ — type inference و turbofish
// rustc -A dead_code ch02_inference.rs && ./ch02_inference
use std::collections::HashMap;

fn main() {
    // inference از literalها
    let v = vec![1, 2, 3]; // Vec<i32>
    println!("sum = {}", v.iter().sum::<i32>()); // turbofish روی متد

    // inference از «استفاده» — نوع HashMap بعداً معلوم می‌شود
    let mut m = HashMap::new();
    m.insert("کلید", 42); // HashMap<&str, i32>
    println!("m = {:?}", m);

    // ambiguity: parse نیاز به نوع هدف دارد
    let s = "123";
    let a: i32 = s.parse().unwrap(); // با annotation نوع
    let b = s.parse::<u8>().unwrap(); // با turbofish
    println!("a = {}, b = {}", a, b);

    // ambiguity در تاپل literalها با collect:
    let nums: Vec<i64> = (0..5).collect();
    println!("nums = {:?}", nums);

    // تابع generic — نوع از آرگومان
    fn dup<T: Clone>(t: T) -> (T, T) {
        (t.clone(), t)
    }
    let pair = dup("سلام"); // (&str, &str)
    println!("{} {}", pair.0, pair.1);

    // معروف‌ترین ambiguity: آرایهٔ خالی
    let empty: Vec<String> = Vec::new(); // بدون annotation نوع ممکن بود مبهم باشد
    println!("empty.len() = {}", empty.len());

    // سایز انواع در این پلتفرم:
    println!("سایز usize={} isize={} f64={} bool={}",
        std::mem::size_of::<usize>(),
        std::mem::size_of::<isize>(),
        std::mem::size_of::<f64>(),
        std::mem::size_of::<bool>());
}
