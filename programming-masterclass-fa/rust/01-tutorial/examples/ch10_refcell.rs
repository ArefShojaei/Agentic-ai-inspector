// فصل ۱۰ — RefCell و Cell: interior mutability
// rustc -A dead_code ch10_refcell.rs && ./ch10_refcell
// قوانین borrow از compile-time به runtime منتقل می‌شوند!

use std::cell::{Cell, RefCell};

// گزارشگری که خودش «گزارش» می‌سازد ولی API اش فقط &self دارد:
struct Logger {
    // Cell برای Copy types — بدون نیاز به borrow
    count: Cell<u32>,
    // RefCell برای هر type — با چک قرض در runtime
    messages: RefCell<Vec<String>>,
}

impl Logger {
    fn new() -> Self {
        Logger {
            count: Cell::new(0),
            messages: RefCell::new(Vec::new()),
        }
    }

    // فقط &self — ولی داخل، mutation اتفاق می‌افتد (interior mutability)
    fn log(&self, msg: &str) {
        self.count.set(self.count.get() + 1); // Cell: بدون قرض
        // self.count.set(self.count.get() + 1) — atomic نیست ولی تک‌thread اوکی
        let mut msgs = self.messages.borrow_mut(); // قرض mutable در runtime
        msgs.push(msg.to_string());
    } // قرض borrow_mut اینجا تمام می‌شود

    fn report(&self) -> String {
        let msgs = self.messages.borrow(); // قرض فقط‌خواندنی
        format!("{} پیام: {}", self.count.get(), msgs.join(" | "))
    }
}

fn main() {
    let logger = Logger::new(); // نه mut!
    logger.log("شروع");
    logger.log("مرحلهٔ دوم");
    logger.log("پایان");
    println!("{}", logger.report());

    // RefCell ساده:
    let cell = RefCell::new(5);
    {
        let mut m = cell.borrow_mut();
        *m += 1;
    } // قرض تمام شد — وگرنه خطای runtime در پایین
    println!("بعد از تغییر: {}", cell.borrow());

    // قواعد XOR همچنان برقرارند — فقط چک در runtime است.
    // این را باز کنید تا panic را ببینید:
    // let a = cell.borrow();
    // let b = cell.borrow_mut(); // panic: already borrowed as immutable
    // println!("{}", a);

    // الگوی معروف Rc<RefCell<T>> — اشتراک + تغییر:
    use std::rc::Rc;
    let shared = Rc::new(RefCell::new(vec![1, 2, 3]));
    let writer = Rc::clone(&shared);
    writer.borrow_mut().push(4); // دست اول push می‌کند
    shared.borrow_mut().push(5); // دست دوم هم!
    println!("shared = {:?}", shared.borrow());

    // Cell برای اعداد:
    let flag = Cell::new(false);
    flag.set(true);
    println!("flag = {}", flag.get());

    // ترفند: try_borrow_mut — بدون panic:
    let c2 = RefCell::new(0);
    let hold = c2.borrow(); // قرض immutable داریم
    match c2.try_borrow_mut() {
        Ok(_) => println!("گیریم!"),
        Err(_) => println!("try_borrow_mut شکست خورد چون قرضِ فقط‌خواندنی فعال است"),
    }
    drop(hold);
    println!("بعد از رها کردن قرض: try_borrow_mut = {:?}", c2.try_borrow_mut().map(|_| ()));
}
