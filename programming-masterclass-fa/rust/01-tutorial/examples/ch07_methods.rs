// فصل ۷ — method syntax و impl blocks
// rustc -A dead_code ch07_methods.rs && ./ch07_methods

#[derive(Debug, Default, Clone, PartialEq)]
struct Rect {
    width: f64,
    height: f64,
}

impl Rect {
    // associated function (بدون self) — نقش constructor
    pub fn new(width: f64, height: f64) -> Self {
        // Self = نوعی که این impl برایش است (Rect)
        Self { width, height }
    }

    pub fn square(side: f64) -> Self {
        // یکی دیگر — چند associated function مجاز است
        Self { width: side, height: side }
    }

    // method فقط‌خواندنی — &self
    pub fn area(&self) -> f64 {
        self.width * self.height
    }

    pub fn perimeter(&self) -> f64 {
        2.0 * (self.width + self.height)
    }

    // method تغییردهنده — &mut self
    pub fn scale(&mut self, k: f64) {
        self.width *= k;
        self.height *= k;
    }

    // مصرف‌کننده — self (مالکیت گرفته می‌شود)
    pub fn into_tuple(self) -> (f64, f64) {
        (self.width, self.height)
    }

    pub fn can_hold(&self, other: &Rect) -> bool {
        self.width >= other.width && self.height >= other.height
    }
}

// می‌شود چند impl block داشت — کامپایلر همه را یکی می‌بیند
impl Rect {
    pub fn is_square(&self) -> bool {
        (self.width - self.height).abs() < f64::EPSILON
    }
}

fn main() {
    let mut r = Rect::new(3.0, 4.0); // :: برای associated functions
    println!("r = {:?}", r);
    println!("مساحت = {}", r.area()); // . برای متدها
    println!("محیط   = {}", r.perimeter());
    println!("مربع است؟ {}", r.is_square());

    r.scale(2.0);
    println!("بعد از scale×2: {:?}", r);

    let s = Rect::square(5.0);
    println!("s مربع است؟ {}", s.is_square());
    println!("r می‌تواند s را در خود جای دهد؟ {}", r.can_hold(&s));

    // into_tuple مالکیت r را می‌گیرد — r بعدش مرده است
    let (w, h) = r.into_tuple();
    println!("مختصات: ({}, {})", w, h);

    // Default derive:
    let d: Rect = Rect::default();
    println!("default = {:?}", d);

    // فراخوانی زنجیره‌ای — همه متدها روی temporary ها:
    let total: f64 = vec![Rect::new(1.0, 1.0), Rect::square(2.0)]
        .iter()
        .map(Rect::area) // متد به‌عنوان تابع! (method reference مانند)
        .sum();
    println!("مجموع مساحت‌ها = {}", total);
}
