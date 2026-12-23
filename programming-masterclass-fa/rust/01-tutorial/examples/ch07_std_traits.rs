// فصل ۷ — traitهای استاندارد: Display، From/Into، Iterator، Default، PartialEq
// rustc -A dead_code ch07_std_traits.rs && ./ch07_std_traits

use std::convert::TryInto; // برای try_into (در edition 2015 rustc خالی)
use std::fmt;

#[derive(Debug, Default, Clone, PartialEq)]
struct Point {
    x: i32,
    y: i32,
}

// Display — برای چاپ خوش‌فرم با {}
impl fmt::Display for Point {
    fn fmt(&self, f: &mut fmt::Formatter<'_>) -> fmt::Result {
        // Formatter lifetime با '_' — کامپایلر خودش elision می‌کند
        write!(f, "({}, {})", self.x, self.y)
    }
}

// From — تبدیل نوع
#[derive(Debug)]
struct Meters(f64);
#[derive(Debug)]
struct Feet(f64);

impl From<Meters> for Feet {
    fn from(m: Meters) -> Self {
        Feet(m.0 * 3.280_84)
    }
}

// Iterator — فقط next() کافی است تا کل اکوسیستم مجانی شود!
struct Countdown {
    remaining: u32,
}

impl Iterator for Countdown {
    type Item = u32;

    fn next(&mut self) -> Option<u32> {
        if self.remaining == 0 {
            None // پایان
        } else {
            self.remaining -= 1;
            Some(self.remaining + 1)
        }
    }
}

fn main() {
    let p = Point { x: 3, y: 4 };
    let q = Point::default(); // (0,0)
    println!("Display: {}", p);
    println!("Debug:   {:?}", p);

    // PartialEq
    println!("p == q ? {}", p == q);
    let p2 = p.clone();
    println!("p == p.clone() ? {}", p == p2);

    // From → Into مجانی می‌شود:
    let m = Meters(100.0);
    let f: Feet = m.into(); // چون From<Meters> for Feet پیاده شده
    println!("۱۰۰ متر = {:?} فوت", f);

    // Iterator سفارشی:
    let countdown = Countdown { remaining: 5 };
    let collected: Vec<u32> = countdown.collect(); // مصرف iterator
    println!("countdown = {:?}", collected);

    // حالا همهٔ adaptorها مجانی است:
    let squares: Vec<u32> = Countdown { remaining: 6 }
        .map(|n| n * n)
        .filter(|n| *n % 2 == 0)
        .collect();
    println!("مربع‌های زوج = {:?}", squares);

    // مجموع و مقدار بیشینه:
    let sum: u32 = Countdown { remaining: 101 }.sum();
    println!("مجموع ۱..=۱۰۰ = {}", sum);

    // TryFrom/TryInto مفهومی — Result برمی‌گردانند:
    let small: Result<u8, _> = 300i32.try_into();
    println!("300.try_into::<u8>() = {:?}", small);

    // to_string از Display می‌آید:
    let s = p.to_string();
    println!("to_string: {}", s);
}
