// فصل ۱۱ — thread::spawn و join و move closure
// rustc -A dead_code ch11_threads.rs && ./ch11_threads
use std::thread;

fn main() {
    // thread ساده:
    let handle = thread::spawn(|| {
        for i in 1..=3 {
            println!("  [فرزند] {}", i);
            thread::sleep(std::time::Duration::from_millis(20));
        }
        "جواب ترد فرزند" // thread می‌تواند مقدار برگرداند!
    });

    println!("[اصلی] شروع کار موازی…");
    for i in 1..=3 {
        println!("[اصلی] {}", i);
        thread::sleep(std::time::Duration::from_millis(25));
    }

    // join → Result<T, Box<dyn Any + Send>> — Err یعنی ترد panic کرده
    match handle.join() {
        Ok(msg) => println!("فرزند گفت: {}", msg),
        Err(e) => println!("فرزند panic کرد: {:?}", e),
    }

    // move closure — مالکیت به داخل ترد می‌رود:
    let data = vec![10, 20, 30];
    let h = thread::spawn(move || {
        // بدون move: خطای lifetime (ترد ممکن است بیشتر از data زندگی کند)
        let total: i32 = data.iter().sum();
        format!("مجموع: {}", total)
    });
    // println!("{:?}", data); // ⚠️ خطا — data به ترد منتقل شد
    println!("{}", h.join().unwrap());

    // اسم‌گذاری thread (Rust 1.60+):
    let named = thread::Builder::new()
        .name("worker-۱".to_string())
        .spawn(|| {
            println!("اسم من: {:?}", thread::current().name());
        })
        .unwrap();
    named.join().unwrap();

    // ترد panic می‌کند — ولی برنامه ادامه می‌دهد:
    let boom = thread::spawn(|| {
        panic!("ترد منفجر شدم!");
    });
    let res = boom.join();
    println!("نتیجهٔ join بعد از panic: {}", res.is_err());

    // تعداد threadهای منطقی:
    println!("CPUهای منطقی: {}", thread::available_parallelism().map(|n| n.get()).unwrap_or(1));
}
