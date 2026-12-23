// فصل ۱۲ — closures: سه trait و کاربردها
// rustc -A dead_code ch12_closures.rs && ./ch12_closures

fn main() {
    // closure ساده — نوع از context استنتاج می‌شود
    let add = |a: i32, b: i32| a + b;
    let square = |x| x * x; // بدون annotation — از فراخوانی معلوم می‌شود
    println!("add(2,3) = {}، square(6) = {}", add(2, 3), square(6));

    // closure بدون پارامتر و با بدنه‌ چندخطی:
    let greet = || {
        let who = "دنیا";
        println!("سلام {}!", who);
    };
    greet();

    // capture به سه شکل — با سه trait بیان می‌شود:

    // ۱) Fn — فقط می‌خواند (immutable borrow):
    let factor = 3;
    let mul = |x| x * factor; // factor قرض گرفته می‌شود
    println!("mul(5) = {}، خود factor = {}", mul(5), factor); // factor هنوز قابل استفاده

    // ۲) FnMut — state را تغییر می‌دهد (mutable borrow):
    let mut count = 0;
    let mut tick = || {
        count += 1; // closure count را mutable قرض می‌گیرد
    };
    tick();
    tick();
    println!("count بعد از دو tick = {}", count);

    // ۳) FnOnce — مقدار را مصرف می‌کند (move):
    let owned = String::from("پیام یک‌بارمصرف");
    let consume = move || {
        println!("مصرف شد: {}", owned); // owned مصرف می‌شود
        let _dropped = owned;
    };
    consume(); // یک بار — دوباره نه (چون owned در closure مصرف شده)
    // consume(); // ⚠️ خطا: value used after move

    // move با threadها:
    let data = vec![1, 2, 3];
    let h = std::thread::spawn(move || println!("داده در ترد: {:?}", data));
    h.join().unwrap();

    // توابعی که closure می‌پذیرند — با boundهای مختلف:
    fn apply_fn<F: Fn(i32) -> i32>(f: F, v: i32) -> i32 {
        f(v) // می‌شود چند بار صدا زد
    }
    fn apply_fnonce<F: FnOnce() -> String>(f: F) -> String {
        f() // فقط یک بار
    }
    println!("apply_fn = {}", apply_fn(|x| x + 100, 5));
    println!("apply_fnonce = {}", apply_fnonce(|| String::from("ساخته شد")));

    // ذخیرهٔ closure در struct با Box<dyn Fn>:
    struct Transformer {
        ops: Vec<Box<dyn Fn(i32) -> i32>>,
    }
    let t = Transformer {
        ops: vec![
            Box::new(|x| x * 2),
            Box::new(move |x| x + factor), // factor را capture کرد
        ],
    };
    let mut v = 5;
    for op in &t.ops {
        v = op(v);
    }
    println!("بعد از زنجیره: {}", v); // (5*2)*3+3 = 33

    // بازگشت closure از تابع:
    fn make_adder(n: i32) -> impl Fn(i32) -> i32 {
        move |x| x + n // move لازم — n باید با closure زندگی کند
    }
    let add5 = make_adder(5);
    println!("add5(10) = {}", add5(10));
}
