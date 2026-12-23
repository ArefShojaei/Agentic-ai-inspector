// فصل ۱۲ — iterators: iter/iter_mut/into_iter، adaptors و lazy
// rustc -A dead_code ch12_iterators.rs && ./ch12_iterators

struct Countdown {
    remaining: u32,
}
impl Iterator for Countdown {
    type Item = u32;
    fn next(&mut self) -> Option<u32> {
        if self.remaining == 0 {
            None
        } else {
            self.remaining -= 1;
            Some(self.remaining + 1)
        }
    }
}

fn main() {
    let v = vec![1, 2, 3, 4, 5, 6];

    // سه نقطهٔ شروع — تفاوت مالکیت:
    let r1: Vec<i32> = v.iter().map(|x| *x * 2).collect(); // &i32 — v زنده
    println!("iter:    {:?} (v هنوز هست: {:?})", r1, v);

    let mut w = vec![1, 2, 3];
    let r2: Vec<i32> = w.iter_mut().map(|x| { *x *= 10; *x }).collect(); // &mut
    println!("iter_mut: {:?} — w تغییر کرد: {:?}", r2, w);

    let r3: Vec<i32> = v.into_iter().map(|x| x + 1).collect(); // مالکیت — v مصرف
    println!("into_iter: {:?} (v دیگر نیست)", r3);

    // زنجیرهٔ adaptorها — lazy تا مصرف:
    let it = [1, 2, 3].iter().map(|x| {
        println!("  (پردازش {})", x);
        x * 10
    });
    println!("قبل از collect — هیچی چاپ نشد!");
    let out: Vec<_> = it.collect();
    println!("بعد: {:?}", out);

    // ترکیب‌های پرکاربرد:
    let nums: Vec<i32> = (1..=20).collect();
    let evens_sq: Vec<i32> = nums.iter().filter(|x| **x % 2 == 0).map(|x| x * x).collect();
    println!("مربع زوج‌ها: {:?}", evens_sq);

    let sum: i32 = (1..=100).sum();
    let product: i64 = (1..=10).map(|x| x as i64).product();
    println!("مجموع ۱..۱۰۰ = {}، فاکتوریل ۱۰ = {}", sum, product);

    // enumerate — شماره با مقدار:
    for (i, name) in ["الف", "ب", "ج"].iter().enumerate() {
        println!("{} → {}", i, name);
    }

    // zip — جفت‌کردن:
    let names = ["راست", "کبریت", "اُرجن"];
    let pops = [70000, 300000, 10000];
    let rows: Vec<String> = names
        .iter()
        .zip(pops.iter())
        .map(|(n, p)| format!("{:>8} {:>8}", n, p))
        .collect();
    println!("{}", rows.join("\n"));

    // fold — accumulator عمومی:
    let factorial: u64 = (1..=10).fold(1, |acc, x| acc * x as u64);
    println!("fold فاکتوریل = {}", factorial);

    // take / skip / take_while:
    let s: Vec<i32> = (0..10).take(3).collect();
    let k: Vec<i32> = (0..10).skip(7).collect();
    let tw: Vec<i32> = (0..).take_while(|x| *x < 4).collect();
    println!("take(3)={:?} skip(7)={:?} take_while(<4)={:?}", s, k, tw);

    // chain و rev و flat_map:
    let all: Vec<i32> = (1..=2).chain(5..=6).collect();
    println!("chain = {:?}", all);
    let rev: Vec<i32> = (1..=3).rev().collect();
    println!("rev = {:?}", rev);
    let words: Vec<&str> = "یک دو سه".split_whitespace().flat_map(|w| w.split('،')).collect();
    println!("flat_map = {:?}", words);

    // collect به نقشه! از زوج‌ها:
    use std::collections::HashMap;
    let pairs = [("a", 1), ("b", 2)];
    let map: HashMap<&str, i32> = pairs.iter().copied().collect();
    println!("map = {:?}", map);

    // collect به String:
    let upper: String = "rust".chars().map(|c| c.to_ascii_uppercase()).collect();
    println!("upper = {}", upper);

    // collect به Result — «همه یا هیچ»:
    let nums: Result<Vec<i32>, _> = ["1", "2", "x"].iter().map(|s| s.parse::<i32>()).collect();
    println!("parse همه: {:?}", nums);

    // iterator سفارشی + ترکیب با adaptorها:
    let total: u32 = Countdown { remaining: 10 }
        .zip(Countdown { remaining: 10 })
        .map(|(a, b)| a * b)
        .filter(|x| x % 2 == 0)
        .sum();
    println!("مجموع حاصل‌ضرب‌های زوج ۱..۱۰ = {}", total);

    // performance: iterator vs index — معمولاً برابر یا بهتر (حذف bound-check):
    let data: Vec<u64> = (0..1000).collect();
    let sum_idx: u64 = {
        let mut t = 0;
        for i in 0..data.len() {
            t += data[i]; // با bound-check (که معمولاً کامپایلر حذفش می‌کند)
        }
        t
    };
    let sum_it: u64 = data.iter().sum();
    println!("index = {}، iterator = {} — برابر", sum_idx, sum_it);
}
