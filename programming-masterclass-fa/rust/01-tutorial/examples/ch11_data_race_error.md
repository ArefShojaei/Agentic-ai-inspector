# فصل ۱۱ — «این کد کامپایل نمی‌شود و چرا؟» (data race ها)

## مثال ۱ — Rc بین threadها (شمارندهٔ غیر atomic)

```rust
use std::rc::Rc;
use std::sync::Mutex;
use std::thread;

fn main() {
    let data = Rc::new(Mutex::new(0));
    let mut hs = Vec::new();
    for _ in 0..5 {
        let d = Rc::clone(&data);
        hs.push(thread::spawn(move || {
            *d.lock().unwrap() += 1;
        }));
    }
    for h in hs { h.join().unwrap(); }
    println!("{}", *data.lock().unwrap());
}
```

خطای کامپایل:

```text
error[E0277]: `Rc<Mutex<i32>>` cannot be sent between threads safely
   |
   |         hs.push(thread::spawn(move || {
   |                      ^^^^^^^^^^^ `Rc<Mutex<i32>>` cannot be sent between threads safely
   |
   = help: within `std::thread::JoinHandle<()>`, the trait `Send` is not implemented for `Rc<Mutex<i32>>`
```

**چرا؟** `Rc` شمارش مرجع را با increment غیر atomic انجام می‌دهد؛ دو thread هم‌زمان +۱ کنند → شمارنده گم می‌شود → آزادسازی زودهنگام یا نشت. Rust این را با trait `Send` در **زمان کامپایل** می‌گیرد.
**راه‌حل:** `Arc<Mutex<i32>>` — شمارش atomic.

```rust
use std::sync::Arc;
let data = Arc::new(Mutex::new(0));
// بقیهٔ کد همین — حالا کامپایل می‌شود
```

---

## مثال ۲ — mutation مشترک بدون Mutex

```rust
use std::sync::Arc;
use std::thread;

fn main() {
    let mut counter = Arc::new(0);
    let mut handles = vec![];
    for _ in 0..5 {
        let mut c = Arc::clone(&counter);
        handles.push(thread::spawn(move || {
            *Arc::get_mut(&mut c).unwrap() += 1;
        }));
    }
    for h in handles { h.join().unwrap(); }
    println!("{}", counter);
}
```

خطا (چند مرحله‌ای): ابتدا `cannot borrow data in an Arc as mutable` — چون `&mut` از پشت Arc مشترک ممکن نیست (الگوی XOR بین threadها). **راه‌حل درست:** همان `Arc<Mutex<T>>` از فصل ۱۱ مثال‌ها.

---

## مثال ۳ — رشتهٔ قرض‌شده که زودتر می‌میرد

```rust
use std::thread;

fn main() {
    let data = vec![1, 2, 3];
    let slice = &data[..];
    thread::spawn(|| {
        println!("{:?}", slice);
    });
}
```

خطا: `` `data` does not live long enough `` (E0597) — ترد ممکن است بعد از پایانِ scope زنده بماند ولی `slice` (و منبعش `data`) زودتر مرده است؛ کامپایلر می‌گوید borrow بعد از مرگ مالک استفاده شده است. **راه‌حل:** `thread::spawn(move || println!("{:?}", data))` — مالکیت `data` به ترد منتقل شود.

---

## درس

سه خطای بالا در C++/Java/Go فقط با ابزارهای runtime (sanitizer، TSAN، race detector) یا بدتر: در production پیدا می‌شوند. در Rust، **کامپایل نمی‌شوند**. این همان «fearless concurrency» است: دو marker trait (`Send` و `Sync`) به‌ازای هر type استنتاج می‌شوند و `thread::spawn` به آن‌ها bind است.
