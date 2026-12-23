// فصل ۱۱ — Mutex، RwLock و الگوی Arc<Mutex<T>>
// rustc -A dead_code ch11_mutex.rs && ./ch11_mutex
use std::sync::{Arc, Mutex, RwLock};
use std::thread;

fn main() {
    // Mutex در تک‌thread — دیدن مدل RAII قفل:
    let m = Mutex::new(5);
    {
        let mut num = m.lock().unwrap(); // lock تا زمانی که num drop شود نگه داشته می‌شود
        *num += 1;
    } // ← اینجا قفل آزاد می‌شود (RAII — بدون unlock دستی)
    println!("mutex بعد از update: {:?}", m);

    // الگوی معروف: Arc<Mutex<T>> برای اشتراکِ تغییرپذیر بین threadها
    let counter = Arc::new(Mutex::new(0i32));
    let mut handles = Vec::new();
    for _ in 0..10 {
        let counter = Arc::clone(&counter); // شمارنده +۱ (atomic)
        handles.push(thread::spawn(move || {
            let mut n = counter.lock().unwrap(); // Result چون poison ممکن است
            *n += 1;
        }));
    }
    for h in handles {
        h.join().unwrap();
    }
    println!("شمارنده = {} (تضمینی 10 — بدون race)", *counter.lock().unwrap());

    // poisoning — تردِ panic قفل را «می‌سوزاند»:
    let data = Arc::new(Mutex::new(vec![1, 2, 3]));
    let d2 = Arc::clone(&data);
    let h = thread::spawn(move || {
        let mut v = d2.lock().unwrap();
        v.push(4);
        panic!("ترد وسط کار مرد!"); // قفل هنوز در دست ماست
    });
    let _ = h.join();
    match data.lock() {
        Ok(v) => println!("بدون سم: {:?}", v),
        Err(poisoned) => {
            let v = poisoned.into_inner();
            println!("قفل مسموم شد ولی داده قابل بازیابی: {:?}", v);
        }
    }

    // RwLock — خیلی خواندن، کم نوشتن:
    let config = RwLock::new(String::from("mode=debug"));
    {
        let r1 = config.read().unwrap();
        let r2 = config.read().unwrap(); // چند خواننده هم‌زمان مجاز!
        println!("r1={} r2={}", r1, r2);
    }
    {
        let mut w = config.write().unwrap(); // نویسنده فقط یکی
        *w = String::from("mode=release");
    }
    println!("config جدید: {:?}", config.read().unwrap());

    // جمع چندتایی از threadها:
    let chunks = Arc::new(Mutex::new(Vec::new()));
    let mut hs = Vec::new();
    for id in 0..4 {
        let chunks = Arc::clone(&chunks);
        hs.push(thread::spawn(move || {
            let partial: Vec<u64> = (id * 100..id * 100 + 100).map(|x| x as u64).collect();
            chunks.lock().unwrap().push(partial); // هر ترد پارشالش را می‌گذارد
        }));
    }
    for h in hs {
        h.join().unwrap();
    }
    let total: u64 = chunks
        .lock()
        .unwrap()
        .iter()
        .flatten()
        .sum();
    println!("مجموع ۰..۴۰۰ = {}", total);
}
