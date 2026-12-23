// فصل ۱۰ — Box: heap allocation، بازگشتی و trait object
// rustc -A dead_code ch10_box.rs && ./ch10_box

// لیست پیوندی بازگشتی — بدون Box سایز بی‌نهایت می‌شود و کامپایل نمی‌شود
#[derive(Debug)]
enum List {
    Cons(i32, Box<List>), // Box سایز را به یک pointer ثابت می‌رساند
    Nil,
}

impl List {
    fn new() -> List {
        List::Nil
    }
    fn push(self, v: i32) -> List {
        List::Cons(v, Box::new(self))
    }
    fn len(&self) -> usize {
        match self {
            List::Cons(_, tail) => 1 + tail.len(),
            List::Nil => 0,
        }
    }
    fn sum(&self) -> i32 {
        match self {
            List::Cons(v, tail) => v + tail.sum(),
            List::Nil => 0,
        }
    }
}

trait Animal {
    fn sound(&self) -> &'static str;
}
struct Dog;
struct Cat;
impl Animal for Dog {
    fn sound(&self) -> &'static str {
        "هاپ هاپ"
    }
}
impl Animal for Cat {
    fn sound(&self) -> &'static str {
        "میو"
    }
}

fn main() {
    // Box برای type بزرگ:
    let big = Box::new([0u8; 1000]); // بافر روی heap
    println!("سایز خود Box = {} بایت (فقط pointer)", std::mem::size_of::<Box<[u8; 1000]>>());
    println!("اولین عنصر = {}", big[0]);

    // لیست پیوندی:
    let list = List::new().push(1).push(2).push(3);
    println!("list = {:?}", list);
    println!("len = {}، sum = {}", list.len(), list.sum());

    // Box با trait object:
    let animals: Vec<Box<dyn Animal>> = vec![Box::new(Dog), Box::new(Cat)];
    for a in &animals {
        println!("صدا: {}", a.sound());
    }

    // Box از closure:
    let f: Box<dyn Fn(i32) -> i32> = Box::new(|x| x * 3 + 1);
    println!("f(4) = {}", f(4));

    // deref خودکار — Box مثل خود مقدار رفتار می‌کند:
    let s = Box::new(String::from("سلام از heap"));
    println!("len = {} — بدون deref صریح", s.len()); // s.len() نه (*s).len()

    // فرستادن Box به تابع — مالکیت روی heap منتقل می‌شود:
    fn take_big(b: Box<[u8; 1000]>) -> usize {
        b.len()
    }
    println!("take_big = {}", take_big(Box::new([1u8; 1000])));
}
