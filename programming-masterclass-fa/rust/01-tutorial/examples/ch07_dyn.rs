// فصل ۷ — dyn Trait: trait object و static vs dynamic dispatch
// rustc -A dead_code ch07_dyn.rs && ./ch07_dyn

trait Shape {
    fn area(&self) -> f64;
    fn name(&self) -> &'static str;
}

struct Circle {
    radius: f64,
}
struct Square {
    side: f64,
}
struct Triangle {
    base: f64,
    height: f64,
}

impl Shape for Circle {
    fn area(&self) -> f64 {
        std::f64::consts::PI * self.radius * self.radius
    }
    fn name(&self) -> &'static str {
        "دایره"
    }
}
impl Shape for Square {
    fn area(&self) -> f64 {
        self.side * self.side
    }
    fn name(&self) -> &'static str {
        "مربع"
    }
}
impl Shape for Triangle {
    fn area(&self) -> f64 {
        0.5 * self.base * self.height
    }
    fn name(&self) -> &'static str {
        "مثلث"
    }
}

// static dispatch — generic: کد برای هر نوع جدا monomorphize می‌شود
fn print_static<S: Shape>(s: &S) {
    println!("[static] {} مساحت = {:.3}", s.name(), s.area());
}

// dynamic dispatch — vtable: یک کد برای همه
fn print_dynamic(s: &dyn Shape) {
    println!("[dyn]    {} مساحت = {:.3}", s.name(), s.area());
}

fn main() {
    let c = Circle { radius: 1.0 };
    let s = Square { side: 2.0 };
    let t = Triangle { base: 3.0, height: 4.0 };

    // static dispatch:
    print_static(&c);
    print_static(&s);

    // dynamic dispatch با reference:
    print_dynamic(&c);
    print_dynamic(&s);

    // مجموعهٔ ناهمگون — فقط با trait object ممکن است:
    let shapes: Vec<Box<dyn Shape>> = vec![
        Box::new(c),
        Box::new(s),
        Box::new(t),
    ];
    let mut total = 0.0;
    for sh in &shapes {
        println!("{} → {:.3}", sh.name(), sh.area());
        total += sh.area();
    }
    println!("مجموع مساحت‌ها = {:.3}", total);

    // سایزها — dyn همیشه یک pointer (fat pointer با vtable):
    println!("سایز Box<dyn Shape> = {} بایت", std::mem::size_of::<Box<dyn Shape>>());
    println!("سایز Circle = {}، Square = {}", std::mem::size_of::<Circle>(), std::mem::size_of::<Square>());

    // closure هم trait object می‌شود:
    let funcs: Vec<Box<dyn Fn(i32) -> i32>> = vec![
        Box::new(|x| x + 1),
        Box::new(|x| x * 10),
    ];
    for f in &funcs {
        println!("f(5) = {}", f(5));
    }
}
