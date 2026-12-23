// فصل ۱۱ — channel (mpsc): ارسال ownership بین threadها
// rustc -A dead_code ch11_channel.rs && ./ch11_channel
use std::sync::mpsc;
use std::thread;
use std::time::Duration;

fn main() {
    // کانال ساده:
    let (tx, rx) = mpsc::channel();
    thread::spawn(move || {
        let msgs = ["یک", "دو", "سه"];
        for m in msgs {
            tx.send(m).unwrap(); // send مالکیت پیام را move می‌کند
            thread::sleep(Duration::from_millis(30));
        }
    }); // tx اینجا drop می‌شود → کانال بسته می‌شود

    // rx یک Iterator است — تا بسته شدن همهٔ فرستنده‌ها
    for received in rx {
        println!("دریافت: {}", received);
    }
    println!("کانال بسته شد — حلقه تمام شد");

    // چند فرستنده (multi-producer):
    let (tx, rx) = mpsc::channel();
    let mut producers = Vec::new();
    for id in 1..=3 {
        let tx = tx.clone(); // هر فرستنده نسخهٔ خودش
        producers.push(thread::spawn(move || {
            for i in 0..3 {
                tx.send(format!("P{}-{}", id, i)).unwrap();
            }
        }));
    }
    drop(tx); // فرستندهٔ اصلی — وگرنه کانال هرگز بسته نمی‌شود!
    let mut got = Vec::new();
    for m in rx {
        got.push(m);
    }
    println!("پیام‌های دریافتی: {} تا", got.len());
    // ترتیب بین threadها نامشخص است ولی پیام‌های هر thread به‌هم می‌چسبند نه لزوماً

    // send مصرف مالکیت — ببینیم:
    let (tx2, rx2) = mpsc::channel();
    let data = String::from("سلام");
    tx2.send(data).unwrap();
    // println!("{}", data); // ⚠️ خطا: value moved در send
    let received = rx2.recv().unwrap(); // مالکیت به گیرنده رسید
    println!("گیرنده: {}", received);

    // try_recv — بدون block:
    let (tx3, rx3) = mpsc::channel();
    println!("try_recv (خالی): {:?}", rx3.try_recv()); // Err (Empty)
    tx3.send(1).unwrap();
    println!("try_recv (پر): {:?}", rx3.try_recv()); // Ok(1)

    for h in producers {
        h.join().unwrap();
    }
}
