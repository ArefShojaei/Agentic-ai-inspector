// فصل ۱۰ — Deref و Deref coercion — چرا Box<String> مثل &str جواب می‌دهد
// rustc -A dead_code ch10_deref.rs && ./ch10_deref
use std::ops::Deref;

// smart pointer سفارشی خودمان:
struct MyBox<T>(T);

impl<T> MyBox<T> {
    fn new(t: T) -> Self {
        MyBox(t)
    }
}

// Deref — تبدیل &MyBox<T> به &T
impl<T> Deref for MyBox<T> {
    type Target = T;

    fn deref(&self) -> &T {
        &self.0
    }
}

fn greet(name: &str) -> String {
    format!("سلام، {}!", name)
}

fn main() {
    let boxed = MyBox::new(String::from("دنیا"));

    // سه سطح deref — همه یک‌کار می‌کنند:
    let s1: &String = &boxed; // &MyBox<String> → &String (deref coercion)
    let s2: &str = &boxed; // → &str (یک deref دیگر از خود String)
    let s3 = &**boxed; // صریح — manual deref دوتایی

    println!("{}", greet(&boxed)); // coercion خودکار!
    println!("s1 = {}، s2 = {}، s3 = {}", s1, s2, s3);

    // زنجیرهٔ coercion که کامپایلر خودش انجام می‌دهد:
    // &MyBox<String> --deref--> &String --deref--> &str

    // همین اتفاق برای Box و Rc هم می‌افتد:
    let b = Box::new(String::from("با Box"));
    println!("{}", greet(&b)); // Box: coercion

    use std::rc::Rc;
    let r = Rc::new(String::from("با Rc"));
    println!("{}", greet(&r)); // Rc: coercion

    // نتیجهٔ عملی این است که تابعی که &str می‌گیرد، از
    // &String، &Box<String>، &Rc<String>، &MyBox<String> همه قبول می‌کند!

    // DerefMut هم هست (برای &mut) — همین زنجیره برای حالت نوشتاری:
    use std::ops::DerefMut;
    struct Counter(u32);
    impl Deref for Counter {
        type Target = u32;
        fn deref(&self) -> &u32 {
            &self.0
        }
    }
    impl DerefMut for Counter {
        fn deref_mut(&mut self) -> &mut u32 {
            &mut self.0
        }
    }
    let mut c = Counter(0);
    *c = 42; // از پشت DerefMut مقدار می‌دهیم
    println!("c = {}", *c);
}
