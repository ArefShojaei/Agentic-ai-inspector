# آموزش جامع زبان Rust — نسخهٔ فارسی (Rust 2021 edition)

این آموزش برای کسانی نوشته شده که برنامه‌نویسی را بلدند و می‌خواهند Rust را «درست» یاد بگیرند؛ یعنی نه فقط syntax، بلکه فلسفه و مدل حافظه‌ای که Rust را منحصره‌به‌فرد می‌کند. اگر از C++ یا Go یا Java می‌آیید، جای درستی هستید.

## روش استفاده از این آموزش

- هر فصل را بخوانید، بعد مثال‌های مرتبطش را از پوشهٔ `examples/` کامپایل و اجرا کنید:

```bash
cd examples
rustc -A dead_code ch01_hello.rs
./ch01_hello
```

- مثال‌ها **بدون cargo** کامپایل می‌شوند تا ساده بمانند. در دنیای واقعی حتماً از cargo استفاده کنید (فصل ۱).
- بخش‌هایی با عنوان «⚠️ این کد کامپایل نمی‌شود» عمداً خطادارند تا borrow checker را «ببینید». متن خطا را بخوانید — این بهترین معلم Rust است.

---

## فصل ۱: Rust چیست و فلسفهٔ آن

Rust یک زبان سیستم‌سطح (system-level) است که هدف اصلیش این است: **سرعت C++ بدون خطاهای حافظه، و ایمنی (safety) بدون garbage collector**. این جمله را باز می‌کنیم چون سه ادعای بزرگی داخلش است:

**۱) ایمنی حافظه در زمان کامپایل.** سه دسته خطای بزرگ C/C++ — use-after-free، double free و data race — در Rust «در زمان کامپایل» توسط **borrow checker** گرفته می‌شوند، نه در runtime و نه در production. رکن این معجزه، سیستم **ownership** است که در فصل ۵ مفصل می‌خوانیم.

**۲) بدون garbage collector.** زبان‌هایی مثل Java و Go با GC حافظه را مدیریت می‌کنند؛ GC یعنی pauseهای غیرقابل‌پیش‌بینی و overhead. Rust با ownership مشخص می‌کند هر مقدار دقیقاً «یک مالک» دارد و وقتی مالک از scope خارج شود، مقدار **بدون هیچ GCای** و در زمان کامپایل قابل‌پیش‌بینی آزاد می‌شود (deterministic destruction — شبیه RAII در C++ ولی تضمین‌شده).

**۳) Zero-cost abstraction.** abstractionهای سطح بالا (iterator، closure، generic) هزینهٔ runtime ندارند؛ آن‌ها در زمان کامپایل به کدی هم‌ارزِ دستی تبدیل می‌شوند. اصل معروف David Abrahams: «اگر برای یک abstraction پول می‌دهی، فقط برای چیزی که استفاده نمی‌کنی می‌دهی.» (If you don't use it, you don't pay for it.)

نتیجهٔ عملی: Rust در OSها (کرنل لینوکس اکنون بخشی Rust دارد)، WebAssembly، embedded، شبکه (tokio) و ابزارهای CLI (ripgrep که از grep سریع‌تر است) همه‌جای کار است.

### cargo — ابزار همه‌کاره

cargo مدیر پروژه، dependency و build سیستم Rust است. مفاهیم کلیدی:

- **crate**: واحد کامپایل Rust. یک binary crate یا یک library crate.
- **module**: سیستم تقسیم کد داخل یک crate (با `mod`).
- **workspace**: چند crate مرتبط در یک ریپوی واحد.

دستورات اصلی:

```bash
cargo new hello        # پروژهٔ جدید (می‌سازد: Cargo.toml و src/main.rs)
cargo build            # کامپایل debug (خروجی در target/debug/)
cargo run              # build + اجرا
cargo check            # فقط چک کامپایل — بسیار سریع، بدون تولید باینری
cargo build --release  # بهینه‌شده برای production (خروجی در target/release/)
cargo test             # اجرای تست‌ها
cargo doc --open       # تولید مستندات از کامنت‌های ///
```

### hello world با cargo

```bash
cargo new hello
cd hello
cargo run
```

فایل `src/main.rs`:

```rust
fn main() {
    println!("Hello, world!");  // ! یعنی macro است نه تابع
}
```

و `Cargo.toml` — بیایید خط به خط بخوانیمش:

```toml
[package]              # بخش metadata پروژه
name = "hello"         # نام crate — اسم باینری هم همین می‌شود
version = "0.1.0"      # semver: major.minor.patch
edition = "2021"       # «نسخهٔ زبان» — استاندارد زبان را تعیین می‌کند

[dependencies]         # crateهای خارجی (از crates.io)
# rand = "0.8"        # مثلاً — فعلاً هیچ
```

نکتهٔ مهم: `edition` با نسخهٔ کامپایلگر فرق دارد. کامپایلگر شما ممکن است 1.100 باشد ولی کد با قواعد edition 2021 کامپایل شود. edition اجازه می‌دهد Rust backward-compatibility را «کنترل‌شده» بشکند؛ کد قدیمی با edition 2015 همچنان کامپایل می‌شود.

مثال‌های این فصل: `ch01_hello.rs`، `ch01_cargo_demo.rs`، `ch01_Cargo.toml` (نمونهٔ کامل).

---

## فصل ۲: متغیرها، mutability و انواع پایه

### let و mut

در Rust متغیرها به‌صورت پیش‌فرض **immutable** هستند:

```rust
let x = 5;
// x = 6;          // خطا! cannot assign twice to immutable variable
let mut y = 5;     // با mut قابل تغییر است
y = 6;             // اوکی
```

این تصمیم طراحی عمدی است: اگر مقدار ۹۰٪ مواقع نباید تغییر کند، زبان باید همان ۹۰٪ را پیش‌فرض بگذارد. immutability هم به کامپایلر اجازهٔ بهینه‌سازی می‌دهد و هم به خوانندهٔ کد اطمینان.

### shadowing

می‌توانید متغیری هم‌نام تعریف کنید؛ متغیر جدید متغیر قبلی را «می‌پوشاند»:

```rust
let x = 5;
let x = x + 1;      // x جدید = 6 — یک binding کاملاً جدید
let x = x * 2;      // x جدید = 12
let spaces = "   ";
let spaces = spaces.len();  // حتی می‌تواند نوع عوض کند! (usize)
```

فرق shadowing با `mut`: shadowing یک binding جدید می‌سازد (حتی با نوع جدید)، ولی `mut` همان مقدار را عوض می‌کند و تغییر نوع ممنوع است. این الگو در تبدیل رشته به عدد خیلی پرکاربرد است:

```rust
let n: i32 = text.trim().parse()?;   // از &str به i32 با shadowing
```

### انواع پایه

| گروه | انواع | یادداشت |
|---|---|---|
| عدد صحیح | `i8..i128`, `u8..u128`, `isize`, `usize` | `i` علامت‌دار، `u` بی‌علامت؛ `usize` هم‌اندازهٔ pointer |
| ممیز شناور | `f32`, `f64` | پیش‌فرض `f64` |
| بولی | `bool` | فقط `true`/`false` |
| کاراکتر | `char` | **۴ بایت** — یعنی یک scalar یونیکد، نه ASCII! `let c = 'ش';` اوکی است |
| تاپل / آرایه | فصل ۳ | |

نکتهٔ literalها: `57u8`، `1_000_000`، `0xff`، `0b1010`، `0o77`، `b'A'` (byte literal از نوع `u8`).

### Integer overflow — رفتار debug در برابر release

این یکی از سوالات کلاسیک است. وقتی مقدار از محدودهٔ نوع بیرون می‌زند:

```rust
let a: u8 = 250;
let b = a + 10;   // 260 > 255 → overflow!
```

- **در debug** (پیش‌فرض `cargo build`): برنامه **panic** می‌کند با پیام `attempt to add with overflow`. Rust در حالت توسعه arithmetic را checked گذاشته است.
- **در release** (`--release`): عملیات **two's complement wraparound** انجام می‌شود (مثل C unsigned) — یعنی 260 می‌شود 4. این undefined behavior نیست، ولی ممکن است با انتظارتان فرق داشته باشد.

اگر رفتار مشخص می‌خواهید، متدهای صریح دارید:

```rust
let a: u8 = 250;
let b = a.checked_add(10);     // Option<u8> → None
let c = a.saturating_add(10);  // 255 — قفل در سقف
let d = a.wrapping_add(10);    // 4  — wrap صریح
let (e, of) = a.overflowing_add(10);  // (4, true)
```

### Type inference

کامپایلر Rust قدرتمند type inference دارد:

```rust
let v = vec![1, 2, 3];       // Vec<i32> — از literalها فهمید
let mut m = std::collections::HashMap::new();
m.insert("k", 5);             // HashMap<&str, i32> — از استفاده فهمید
let g = |x| x * 2;            // closure — نوع از context
```

ولی گاهی ambiguity دارید: `let x = "5".parse();` — چی؟ باید بنویسید:

```rust
let x: i32 = "5".parse().unwrap();
let y = "5".parse::<i32>().unwrap();   // سینتکس turbofish: ::
```

### const و static

```rust
const MAX_POINTS: u32 = 100_000;        // کامپایل-time، نوع صریح اجباری
static LANGUAGE: &str = "Rust";         // آدرس ثابت، کل عمر برنامه
static mut COUNTER: u32 = 0;            // mutable static — فقط در unsafe!
```

فرق‌ها: `const` مقداری است که در زمان کامپایل محاسبه می‌شود و هرجا استفاده شود جایگزین (copy) می‌شود؛ `static` یک مکان ثابت حافظه با lifetime `'static` است. `const` هرگز `mut` نمی‌شود؛ mutable static فقط با `unsafe` قابل دسترسی است چون data race ایجاد می‌کند — Rust اینجا هم شما را از خودتان نجات می‌دهد!

مثال‌ها: `ch02_variables.rs`، `ch02_overflow.rs`، `ch02_inference.rs`.

---

## فصل ۳: Data types — tuple، آرایه، slice، String و struct و enum

### Tuple

مجموعه‌ای از چند مقدار با انواع متفاوت:

```rust
let person: (&str, i32, bool) = ("سارا", 30, true);
let (name, age, active) = person;    // destructuring
println!("{} {} {}", person.0, person.1, person.2);  // دسترسی با .0 .1
let unit = ();                        // tuple تهی — «unit»، نوع برگشتی توابع بدون return
```

### Array و slice

```rust
let arr: [i32; 5] = [1, 2, 3, 4, 5];   // طول ثابت، روی stack
let zeros = [0; 8];                     // ۸ تای صفر
let first = arr[0];
let slice: &[i32] = &arr[1..3];        // «view» قرضی از arr — فصل ۵
```

آرایه طولش بخشی از type است: `[i32; 5]` با `[i32; 6]` فرق دارد. **slice** (`&[T]`) یک «reference چاقی» (fat pointer) است: یک pointer به داده + یک طول. slice از هر چیز پیوسته‌ای ساخته می‌شود (آرایه، Vec و…) و مالک داده نیست — فقط «قرض» می‌گیرد.

**نکتهٔ indexing:** `arr[i]` با index خارج از محدوده در **debug panic می‌کند**؛ برای دسترسی امن از `get` استفاده کنید که `Option` می‌دهد: `arr.get(2)` → `Some(&3)` یا `None`.

### String vs &str — مفصل

این پرتکرارترین سوال Rust است؛ جدی نگاه می‌کنیم.

`&str` (string slice):
- یک pointer به دنبالهٔ بایت UTF-8 + طول.
- می‌تواند به رشتهٔ literal داخل باینری (با lifetime `'static`) اشاره کند، یا به بخشی از یک `String`.
- **immutable** و «قرضی» است؛ مثل `&[u8]` ولی با تضمین UTF-8.

`String`:
- یک struct با سه فیلد: pointer به heap + طول (len) + ظرفیت (capacity).
- **مالک** بافر heap است؛ وقتی از scope خارج شود حافظه آزاد می‌شود.
- رشدپذیر: `push_str`، `push`، `+`، `format!`.

```rust
let literal: &str = "سلام";                     // داخل باینری، 'static
let mut owned: String = String::from("سلام");   // روی heap
owned.push_str(" دنیا");                        // رشد می‌کند
let part: &str = &owned[0..8];                  // قرض گرفتن بخشی از owned (بایت ۰ تا ۸)
```

**چرا `s[0]` کامپایل نمی‌شود؟** چون رشته‌های Rust همیشه UTF-8 هستند و «کاراکتر» مفهوم ساده‌ای نیست:

- `"hello".len()` = 5 ولی `"سلام".len()` = **8** (هر حرف فارسی ۲ بایت است).
- `s[0]` چه چیزی را برگرداند؟ بایتِ صفرم؟ codepoint؟ grapheme cluster (مثل «گ» که از چند codepoint ساخته شده)? Rust جوابش را «هیچ‌کدام» می‌گذارد؛ indexing مستقیم اصلاً مجاز نیست.

جایگزین‌ها: `s.bytes()` (بایت‌ها)، `s.chars()` (scalarهای یونیکد)، برای grapheme واقعی crate خارجی مثل `unicode-segmentation` لازم است. تبدیل مالکانه: `s.to_string()` یا `s.to_owned()` یا `String::from(s)`.

قاعدهٔ idiom: **توابع پارامتر را `&str` بگیرند** (هم به `String` و هم به literal قبول است — به لطف Deref coercion، فصل ۱۰) و خروجیِ «رشتهٔ تولیدشده» را `String` بدهند.

### struct

سه شکل: named-field، tuple-struct و unit-struct:

```rust
struct User {                              // named fields
    name: String,
    email: String,
    active: bool,
    login_count: u64,
}
struct Color(i32, i32, i32);               // tuple struct — مثل «رنگ RGB»
struct AlwaysEqual;                        // unit struct — فقط نوع، برای trait marker

let u = User {
    name: String::from("مریم"),
    email: String::from("m@example.com"),
    active: true,
    login_count: 0,
};
// struct update syntax:
let u2 = User { email: String::from("new@x.com"), ..u };
```

توجه: `..u` فقط فیلدهایی را move می‌کند که `Copy` ندارند؛ `u.name` بعد از این کار دیگر قابل استفاده نیست چون به `u2` **منتقل (move)** شده است.

### enum — استفاده درست

enum در Rust (مثل tagged union / sum type) بسیار قوی‌تر از enumهای C است؛ هر variant می‌تواند داده حمل کند:

```rust
enum IpAddr {
    V4(u8, u8, u8, u8),          // variant با داده (tuple)
    V6(String),                   // variant با یک فیلد
}
enum Message {
    Quit,                         // بدون داده
    Move { x: i32, y: i32 },      // struct-like
    Write(String),
}
let home = IpAddr::V4(127, 0, 0, 1);
```

اینها با `match` (فصل ۴) مصرف می‌شوند. دو enum مشهور کلیدی:

- **`Option<T>`**: `Some(T)` یا `None` — جایگزین null. تابعی که ممکن است مقدار نداشته باشد `Option<T>` برمی‌گرداند و کامپایلر مجبورتان می‌کند `None` را هندل کنید.
- **`Result<T, E>`**: `Ok(T)` یا `Err(E)` — جایگزین exception (فصل ۹).

مثال‌ها: `ch03_tuples.rs`، `ch03_strings.rs`، `ch03_struct_enum.rs`.

---
## فصل ۴: کنترل جریان و قدرت match

### if — بدون پرانتز، با شرط بولی واقعی

```rust
let n = 7;
if n % 2 == 0 {
    println!("زوج");
} else if n > 5 {
    println!("فرد بزرگ");
} else {
    println!("فرد کوچک");
}
let parity = if n % 2 == 0 { "زوج" } else { "فرد" };  // if یک expression است!
```

شرط `if` حتماً `bool` باید باشد — `if n` (عدد به‌عنوان شرط) کامپایل نمی‌شود؛ برخلاف C.

### match — مفصل

`match` قدرتمندترین ابزار کنترل جریان Rust است؛ یک pattern matching با **exhaustiveness checking**: کامپایلر مطمئن می‌شود همهٔ حالت‌ها پوشش داده شده‌اند:

```rust
fn describe(n: u8) -> String {
    match n {
        0 => "صفر".to_string(),
        1 | 2 | 3 => "کوچک".to_string(),     // چند pattern با |
        4..=9 => "متوسط".to_string(),         // بازهٔ inclusive
        10..=99 => "بزرگ".to_string(),
        _ => "خیلی بزرگ".to_string(),         // wildcard — «هرچیز دیگر»
    }
}
```

**exhaustiveness** یعنی اگر `_` یا همهٔ variantها را نگذارید، خطای کامپایل می‌گیرید. این برای `Option` و `Result` طلاست: فراموش‌کردن حالت `None` غیرممکن می‌شود.

**binding داخل pattern** — قدرت واقعی اینجاست:

```rust
match msg {
    Message::Quit => println!("خروج"),
    Message::Move { x, y } => println!("حرکت به ({}, {})", x, y),  // فیلدها bind می‌شوند
    Message::Write(text) => println!("نوشتن {}", text),            // داده bind می‌شود
}
// @ binding — هم کل مقدار و هم بررسی شرط:
match n {
    x @ 0..=9 => println!("رقم: {}", x),
    _ => {}
}
```

**match guard** — شرط اضافه روی pattern:

```rust
match n {
    x if x % 2 == 0 => println!("{} زوج", x),
    _ => println!("فرد"),
}
```

از Rust 2018 به بعد «match ergonomics» هم هست: می‌توانید روی `&val` با pattern مقدار (بدون `&`) match کنید و کامپایلر خودش reference را هندل می‌کند.

### if let و while let

وقتی فقط یک حالت برایتان مهم است:

```rust
let maybe: Option<i32> = Some(7);
if let Some(v) = maybe {
    println!("داریم: {}", v);
} else {
    println!("نداریم");
}
// while let — حلقه تا وقتی pattern بخورد:
let mut stack = vec![1, 2, 3];
while let Some(top) = stack.pop() {
    println!("pop: {}", top);
}
```

### loop، while و labels

`loop` حلقهٔ بی‌نهایت است که می‌تواند **value برگرداند** (کم‌نظیر بین زبان‌ها):

```rust
let mut counter = 0;
let result = loop {
    counter += 1;
    if counter == 10 {
        break counter * 2;      // break با مقدار → خروجیِ loop
    }
};
// labels:
'outer: for i in 0..5 {
    for j in 0..5 {
        if i * j > 6 { break 'outer; }    // از حلقهٔ بیرونی خارج شو
        continue 'outer;                   // پرش به تکرار بعدیِ حلقهٔ بیرونی
    }
}
```

`for` روی هر چیزی که `IntoIterator` باشد کار می‌کند: آرایه، range، `&Vec`، `&mut Vec`، iterator و… . `for x in v` مالکیت `v` را **مصرف** می‌کند؛ `for x in &v` فقط قرض می‌گیرد — دوبارهً ownership!

مثال‌ها: `ch04_match.rs`، `ch04_if_let.rs`، `ch04_loops.rs`.

---

## فصل ۵: Ownership و Borrowing — قلب Rust (مفصل)

این فصل مهم‌ترین فصل کل آموزش است. اگر این فصل را خوب بفهمید، ۷۰٪ درد Rust برایتان حل شده و ۷۰٪ جذابیتش معلوم می‌شود.

### قوانین ownership

سه قانون ساده که کل مدل حافظه رویشان بنا شده:

1. هر مقدار در Rust یک **مالک (owner)** دارد.
2. در هر لحظه فقط **یک** مالک وجود دارد.
3. وقتی مالک از scope خارج شود، مقدار **drop** می‌شود (حافظه آزاد می‌شود).

```rust
{                                   // scope شروع می‌شود
    let s = String::from("hello");  // s مالک این String است
    // s استفاده می‌شود
}                                   // scope تمام → drop(s) صدا زده می‌شود → heap آزاد می‌شود
```

### move semantics

assignment در Rust به‌طور پیش‌فرض **move** است، نه copy (برای انواع non-Copy):

```rust
let s1 = String::from("hello");
let s2 = s1;                 // s1 به s2 منتقل شد — s1 دیگر «مرده» است
// println!("{}", s1);       // خطا: borrow of moved value: `s1`
```

چرا؟ `String` سه کلمهٔ حافظه است: `(pointer, len, capacity)`. اگر copy عمیق نمی‌شود و فقط این سه کلمه کپی شوند، دو مالک به یک بافر heap داریم → double free در پایان scope. راه‌حل C++ (unique_ptr با move-only) و راه‌حل Go (GC) و راه‌حل Rust این است: **بعد از move، متغیر قبلی از دنیای برنامه حذف می‌شود و کامپایلر استفاده‌اش را error می‌دهد.**

انواع ساده (اعداد، bool، char، تاپل‌ها و آرایه‌های فقط از این‌ها) trait `Copy` دارند و assignment آن‌ها کپی واقعی است:

```rust
let x = 5;
let y = x;       // copy — هر دو زنده‌اند
```

`Copy` و `Drop` با هم جمع نمی‌شوند: هرچی destructor دارد (مثل String) دیگر Copy نمی‌تواند باشد.

**clone** — کپی عمیقِ صریح:

```rust
let s1 = String::from("hello");
let s2 = s1.clone();          // بافر heap هم کپی می‌شود — هزینه دارد
println!("{} {}", s1, s2);    // هر دو زنده
```

قاعدهٔ فرهنگی: clone زیاد «بو»ی غیرidiomatic بودن می‌دهد، ولی بهتر از جنگیدن با borrow checker با کدهای پیچیده است. اول با borrow حل کنید، بعد سراغ clone بروید.

### توابع و ownership

```rust
fn take_ownership(s: String) {         // مالکیت وارد تابع می‌شود
    println!("{}", s);
}                                       // s در اینجا drop می‌شود

fn give_back(s: String) -> String {    // مالکیت برمی‌گردد
    s
}

fn borrow_it(s: &str) {                // فقط قرض! — پایین‌تر
    println!("{}", s);
}

let s = String::from("سلام");
take_ownership(s);                     // بعد از این خط، s مال نیست
// let n = s.len();                    // خطا!
let s2 = String::from("دوباره");
let s3 = give_back(s2);                // مالکیت رفت و برگشت
borrow_it(&s3);                        // فقط قرض — s3 زنده می‌ماند
```

الگوی رایج: مقدار را به تابع بده، تابع نسخهٔ «تغییرکرده» را برگرداند (مثل `s = s.trim()`).

### Borrowing — & و &mut

**reference** یعنی «قرض گرفتن بدون گرفتن مالکیت»:

```rust
fn len(s: &String) -> usize { s.len() }   // &String → قرضِ فقط‌خواندنی
let s = String::from("hello");
let l = len(&s);                           // s همچنان مالِ ماست
```

**قوانین borrow (حیاتی):**

> در هر لحظه، **یا** یک reference mutable (`&mut`)، **یا** هر تعداد reference immutable (`&`) به یک مقدار — **نه هر دو**. (یک mutable XOR چند immutable)

```rust
let mut s = String::from("hello");
let r1 = &s;        // immutable borrow
let r2 = &s;        // اوکی — چند تا immutable
println!("{} {}", r1, r2);
// r1 و r2 اینجا «آخرین استفاده‌شان» بوده → NLL یعنی قرض تمام شده
let r3 = &mut s;    // اوکی — بعد از آخرین استفادهٔ r1/r2
r3.push_str(" world");
```

چرا این قانون؟ فرض کنید هم `&mut` داشته باشید هم `&`: mutable borrow ممکن است بافر را reallocate کند و reference قدمی را «آویزان» (dangling) کند. قانون XOR این کلاس باگ را کامپایل-time می‌کشد.

**⚠️ این کد کامپایل نمی‌شود و چرا:**

```rust
let mut v = vec![1, 2, 3];
let first = &v[0];        // immutable borrow از v
v.push(4);                // mutable borrow → خطا!
println!("{}", first);
```

خطای کامپایل:

```text
error[E0502]: cannot borrow `v` as mutable because it is also borrowed as immutable
  --> src/main.rs:4:5
   |
3  |     let first = &v[0];
   |                  - immutable borrow occurs here
4  |     v.push(4);
   |     ^^^^^^^^^ mutable borrow occurs here
5  |     println!("{}", first);
   |                    ----- immutable borrow later used here
```

دلیل: `push` ممکن است Vec را reallocate کند و `first` به حافظهٔ آزادشده اشاره کند — دقیقاً use-after-free که C++ می‌دهد و Rust نمی‌دهد! راه‌حل: `println!` را قبل از `push` بیاورید یا مقدار `first` را با `*first` copy کنید.

### Dangling reference — وجودش ممکن نیست

```rust
fn dangle() -> &String {            // ⚠️ کامپایل نمی‌شود
    let s = String::from("hello");
    &s                              // s اینجا drop می‌شود → reference آویزان
}
```

خطا: `missing lifetime specifier` / `cannot return reference to local variable`. راه‌حل درست: خود `String` را برگردانید.

### NLL — Non-Lexical Lifetimes

قبل از Rust 2018، scope ها lexic بودند: تا پایانِ scopeِ `{}` قرض ادامه داشت. از 2018 به بعد، borrow تا **آخرین استفاده** معتبر است (NLL). یعنی الگوی بالا — قرض immutable، تمام‌شدنش، بعد قرض mutable — کامپایل می‌شود، چون کامپایلر lifetime قرض را با «استفادهٔ واقعی» تطبیق می‌دهد نه با scope. اگر `r1` را بعد از `r3` هم استفاده می‌کردید، خطا می‌گرفتید.

### معیار انتخاب: value، reference یا mutable reference؟

| موقعیت | چی بفرست | چرا |
|---|---|---|
| تابع فقط می‌خواند | `&T` (یا `&str`/`&[T]`) | بدون هزینه، بدون مصرف مالکیت |
| تابع تغییر می‌دهد | `&mut T` | کارآمد، caller زنده می‌ماند |
| تابع «مصرف‌کننده» است (تبدیل، ذخیره) | `T` به‌عنوان value | مالکیت منتقل و واضح است |
| خروجی از ورودی ساخته می‌شود | `T` بگیر و `T` برگردان | idiomatic |

مثال‌ها: `ch05_ownership.rs`، `ch05_borrowing.rs`، `ch05_borrow_error.md`.

---

## فصل ۶: Lifetime‌ها (مفصل)

lifetime بخش سوم مثلث ownership/borrow است. نکتهٔ روان‌شناختی مهم: **lifetime چیزی را تغییر نمی‌دهد، فقط «توضیح» می‌دهد.** یک annotation lifetime به کامپایلر می‌گوید referenceها چه رابطهٔ طول عمر با هم دارند تا بتواند درستی قرض‌ها را تحلیل کند. Lifetime مربوط به scopeهای متغیرهاست، نه مقدار زمان اجرا.

### مشکل: کامپایلر از کجا بداند؟

```rust
fn longest(x: &str, y: &str) -> &str {     // ⚠️ کامپایل نمی‌شود
    if x.len() > y.len() { x } else { y }
}
```

خروجی یا از `x` است یا از `y`؛ کامپایلر نمی‌داند خروجی چه lifetimeای دارد و آیا با ورودی‌ها سازگار است. جواب:

```rust
fn longest<'a>(x: &'a str, y: &'a str) -> &'a str {
    if x.len() > y.len() { x } else { y }
}
```

معنا: «خروجی تا حدی زنده است که *هر دو* ورودی زنده‌اند» — یعنی کوچک‌ترین lifetime مشترک. `'a` یک generic parameter برای lifetime است؛ مثل `<T>` ولی برای «طول عمر reference».

مهم: این «کوتاه‌تر کردن عمر» چیزی را نمی‌کُشد؛ فقط تضمین می‌دهد کسی به قرضِ مرده دسترسی ندارد.

### قوانین elision — چرا همیشه نمی‌نویسیم؟

کامپایلر سه قانون دارد و اگر با آن‌ها بتوان رابطه را تعیین کرد، شما annotation نمی‌نویسید:

1. هر reference ورودی، lifetime خودش را می‌گیرد (به‌ترتیب: `'a`، `'b`…).
2. اگر فقط **یک** ورودیِ reference باشد، خروجی همان lifetime را می‌گیرد.
3. اگر متد با `&self` باشد، خروجی lifetimeِ `self` را می‌گیرد.

```rust
fn first_word(s: &str) -> &str { ... }      // قانون ۲: خروجی = ورودی
```

اگر قانون‌ها کافی نباشند (مثل `longest` با دو ورودی)، باید خودتان بنویسید.

### Lifetime در struct

اگر struct یک reference نگه دارد، باید lifetimeاش را declare کنید:

```rust
struct Excerpt<'a> {
    part: &'a str,      // Excerpt نمی‌تواند بیشتر از منبعِ part زنده باشد
}

let novel = String::from("من می‌نویسم پس هستم. بخشی از یک رمان");
let first = novel.split('.').next().unwrap();
let e = Excerpt { part: first };     // e نمی‌تواند از novel بیشتر زندگی کند
```

### 'static

معنی‌اش: این reference برای کل اجرای برنامه معتبر است. رشته‌های literal همیشه `'static` هستند چون داخل باینری قرار دارند:

```rust
let s: &'static str = "برنامهٔ من";
```

هشدار: به‌کاربردن `'static` برای «خلاص شدن از شر خطای lifetime» معمولاً علامت بد طراحی است؛ چون یعنی چیزی را نگه می‌دارید که ممکن است دیرتر از مالکش زنده بماند.

### دام‌های رایج و راه‌حل‌ها

**دام ۱: برگرداندن reference به متغیر محلی.** (همان dangling) — راه‌حل: مقدار را برگردانید نه reference را.

**دام ۲: ذخیرهٔ reference داخل struct و بعد آزاد کردن مالک.**

```rust
struct Holder<'a> { name: &'a str }
let holder;
{
    let s = String::from("موقت");
    holder = Holder { name: &s };     // ⚠️ خطا: s تا آخرِ scope بیرونی زنده نیست
}
// println!("{}", holder.name);
```

راه‌حل: یا مالک را داخل struct نگه دارید (`name: String`) یا scope مالک را بزرگ‌تر کنید.

**دام ۳: `longest` با ورودی‌هایی که عمری نابرابر دارند:**

```rust
let s1 = String::from("بلندتر");
let result;
{
    let s2 = String::from("کوتاه");
    result = longest(&s1, &s2);      // خروجی محدود به عمر s2
}
// println!("{}", result);           // ⚠️ خطا: s2 مرده، پس result هم منقضی شده
```

**دام ۴: دو lifetime لازم است نه یکی.** وقتی خروجی فقط از یک ورودی می‌آید، annotation را فقط به همان ببندید:

```rust
fn attach<'a, 'b>(prefix: &'a str, _ctx: &'b str) -> &'a str { prefix }
```

مقایسهٔ ذهنی با C++: در C++ این کلاس خطاها در runtime (یا sanitizer) ظاهر می‌شود؛ در Rust کد اصلاً تولید نمی‌شود.

مثال‌ها: `ch06_lifetime.rs`، `ch06_struct_lifetime.rs`، `ch06_lifetime_error.md`.

---
## فصل ۷: Structهای پیشرفته و Traitها

### method syntax و impl

متدها در بلوک `impl` تعریف می‌شوند و پارامتر اولشان همیشه نوعی از `self` است:

```rust
#[derive(Debug)]
struct Rect { width: f64, height: f64 }

impl Rect {
    // associated function — بدون self، مثل «constructor»
    fn new(width: f64, height: f64) -> Self {   // Self = Rect
        Self { width, height }
    }
    // method — &self: قرض فقط‌خواندنی
    fn area(&self) -> f64 { self.width * self.height }
    // method با قرضِ mutable
    fn scale(&mut self, k: f64) {
        self.width *= k;
        self.height *= k;
    }
    fn can_hold(&self, other: &Rect) -> bool {
        self.width > other.width && self.height > other.height
    }
}
let mut r = Rect::new(3.0, 4.0);    // :: برای associated، . برای method
println!("مساحت: {}", r.area());
r.scale(2.0);
```

هر struct می‌تواند **چند impl block** داشته باشد (مثلاً برای دسته‌بندی، یا implهای conditionally-compiled) — کامپایلر همه را یکی می‌بیند.

انتخاب `self`/`&self`/`&mut self` همان منطق فصل ۵ است: مصرف، قرض، قرضِ mutable.

### Traits — مفصل

trait مثل interface است ولی با قدرت بیشتر: متدهای پیش‌فرض (default method) دارد، می‌تواند generic باشد و روی انواع موجودِ حتی خارج از crate شما implement شود (اگر نوع یا trait مال شما باشد — قانون «coherence»).

```rust
trait Summary {
    fn author(&self) -> String;
    fn summarize(&self) -> String {          // متد پیش‌فرض
        format!("(نوشتهٔ {})", self.author())
    }
}

struct Article { title: String, author_name: String }
impl Summary for Article {
    fn author(&self) -> String { self.author_name.clone() }  // فقط این را override می‌کنیم
}
let a = Article { title: "Rust".into(), author_name: "مریم".into() };
println!("{}", a.summarize());   // از متد پیش‌فرض استفاده شد
```

### trait bound — سه شکل نوشتن generic

```rust
// ۱) impl Trait در پارامتر — خوانا برای نوعِ واحد
fn print1(item: &impl Summary) { println!("{}", item.summarize()); }
// ۲) generic + bound — وقتی چند پارامتر از «همان نوع» لازم دارید
fn largest<T: PartialOrd>(list: &[T]) -> &T { ... }
// ۳) where — وقتی boundها طولانی‌اند
fn process<T, U>(t: T, u: U)
where
    T: Summary + Clone,
    U: Debug,
{ ... }
```

`+` یعنی «هر دو trait». می‌توان trait bound را «به‌عنوان نیاز واقعی تابع» خواند — دقیقاً مثل وابستگی به interface.

### dyn Trait — trait object

```rust
fn draw_dynamic(s: &dyn Shape) { s.draw(); }          // reference به trait object
let shapes: Vec<Box<dyn Shape>> = vec![Box::new(Circle{..}), Box::new(Square{..})];
```

`dyn Trait` یک «type که در runtime مشخص می‌شود» است — پیاده‌سازی با **vtable** (مثل virtual در C++). فرقش با generic: generic **static dispatch** است (کد برای هر نوع جدا monomorphize می‌شود، هزینهٔ صفر، باینری بزرگ‌تر)؛ `dyn` **dynamic dispatch** است (یک کد، یک pointer به vtable، هزینهٔ غیرمستقیم کوچک، باینری کوچک‌تر).

**object safety**: هر trait نمی‌شود trait object. قانون تقریبی: متدها نباید generic باشند، self را باید با سایز مشخص برگردانند (نه `Self`)، و نباید `Self: Sized` بخواهند. مثال معروف: `Clone` object-safe نیست (متدش `Self` برمی‌گرداند)، ولی `Iterator` وقتی به‌صورت `Box<dyn Iterator<Item=T>>` با Item مشخص استفاده شود اوکی است.

قاعدهٔ عملی: «نوع واحد و performance → generic؛ مجموعهٔ ناهمگون در runtime → Box<dyn Trait>».

### traitهای استاندارد که باید بشناسید

| trait | کار | نکته |
|---|---|---|
| `Display`/`Debug` | چاپ با `{}` / `{:?}` | Debug معمولاً با `#[derive(Debug)]` |
| `From`/`Into` | تبدیل نوع | با `impl From<A> for B`، `Into` خودش در می‌آید |
| `TryFrom`/`TryInto` | تبدیل با خطا | `Result` برمی‌گرداند |
| `Iterator` | پیمایش | فقط `next()` را پیاده کنید؛ فصل ۱۲ |
| `Default` | مقدار پیش‌فرض | `Rect::default()`؛ با derive معمولاً کافی است |
| `PartialEq`/`Eq` | مقایسهٔ `==` | Eq علاوه بر آن reflexivity کامل می‌خواهد (برای float نه) |
| `PartialOrd`/`Ord` | مرتب‌سازی | float فقط PartialOrd |
| `Hash` | برای HashMap key | باید با Eq هم‌خوان باشد |
| `Drop` | destructor | cleanup هنگام خروج از scope |
| `Copy`/`Clone` | کپی | Copy = کپی بی‌تکلیف (bitwise) |
| `Deref`/`DerefMut` | deref coercion | فصل ۱۰ |
| `Sized` | سایز compile-time معلوم | trait objectها: `?Sized` |

```rust
#[derive(Debug, Default, PartialEq, Clone)]
struct Point { x: i32, y: i32 }

impl std::fmt::Display for Point {
    fn fmt(&self, f: &mut std::fmt::Formatter<'_>) -> std::fmt::Result {
        write!(f, "({}, {})", self.x, self.y)      // formatter — lifetime elision قانون ۳
    }
}

// From/Into
struct Celsius(f64);
struct Fahrenheit(f64);
impl From<Celsius> for Fahrenheit {
    fn from(c: Celsius) -> Self { Fahrenheit(c.0 * 9.0 / 5.0 + 32.0) }
}
let f: Fahrenheit = Celsius(37.0).into();   // چون From پیاده شده، Into کار می‌کند
```

مثال‌ها: `ch07_methods.rs`، `ch07_traits.rs`، `ch07_std_traits.rs`، `ch07_dyn.rs`.

---

## فصل ۸: Collections — Vec، String و HashMap

### Vec — و چپه در internals

`Vec<T>` = (pointer به heap, len, capacity). رفتار مهم **amortized growth**: وقتی len == capacity شود و push کنید، Vec بافری حدوداً **دو برابر** می‌گیرد و عناصر را منتقل می‌کند؛ میانگین هزینهٔ هر push روی بلندمدت O(1) می‌ماند (سرریز تک‌به‌تک O(n) ولی به‌ندرت).

```rust
let mut v: Vec<i32> = Vec::new();
v.reserve(100);                  // تخصیص پیش‌دستانه — جلوگیری از reallocateهای پی‌درپی
v.push(1);
let v2 = vec![1, 2, 3];          // macro — ساختن با مقادیر اولیه
println!("len={} cap={}", v2.len(), v2.capacity());
let third: Option<&i32> = v2.get(2);    // امن — None به‌جای panic
// ⚠️ جلوگیری از index-out-of-bounds در runtime با [] → panic در debug و release
```

قاعدهٔ مهم فصل ۵ اینجا زخم می‌زند: تا وقتی referenceای از عنصری از Vec دارید، `push` نمی‌توانید بکنید (شاید reallocate شود).

### String

همان که در فصل ۳ گفتیم + این‌ها:

```rust
let mut s = String::with_capacity(32);   // تخصیص اولیه
s.push_str("سلام");
s.push('!');
let full = format!("{} {}", s, "دنیا");  // format! مالک جدید می‌سازد، ارزان و امن
let joined = s + " و " + "دنیا";          // + فقط String + &str — s مصرف می‌شود
```

### HashMap

```rust
use std::collections::HashMap;
let mut scores: HashMap<String, i32> = HashMap::new();
scores.insert(String::from("امیر"), 95);      // کلید و مقدار move می‌شوند!
// بعد از insert، آن String دیگر مال ما نیست
let amir = scores.get("امیر");                 // Option<&i32>
if let Some(score) = scores.get_mut("امیر") { *score += 5; }   // تغییر درجا
```

**entry API** — الگوی «اگر نبود بساز»:

```rust
let text = "سلام سلام دنیا سلام";
let mut freq: HashMap<&str, u32> = HashMap::new();
for word in text.split_whitespace() {
    *freq.entry(word).or_insert(0) += 1;     // یک lookup، نه دو تا
}
```

**HashMap با struct سفارشی**: باید `Hash + Eq` (و به‌طور عملی `PartialEq`) implement کنید؛ ساده‌ترین راه derive است:

```rust
#[derive(Hash, Eq, PartialEq, Debug)]
struct UserId(u64);
let mut m: HashMap<UserId, String> = HashMap::new();
m.insert(UserId(1), String::from("مدیر"));
```

اگر type شما `Eq` و `Hash` مفهوم معنادار ندارد (مثلاً float)، به‌عنوان key مناسب نیست؛ راه‌حل: newtype با تبدیل به bits (`f64::to_bits`) — یک idiom معروف.

نکتهٔ ownership: `HashMap::insert` مالکیت key و value را می‌گیرد؛ اگر دوباره با همان key insert کنید، مقدار قبلی **replace** و برگردانده می‌شود (`insert` مقدار قدیمی را `Option<V>` برمی‌گرداند). برای گرفتنِ key مالکانه بعداً: `remove(key)` مقدار را برمی‌گرداند.

Performance: HashMap با SipHash-1-3 در برابر HashDoS مقاوم است؛ برای اعداد با crate `nohash-hasher` یا `FxHashMap` سریع‌تر می‌شود — مفهومی همین‌قدر کافی است.

مثال‌ها: `ch08_vec.rs`، `ch08_hashmap.rs`، `ch08_wordcount.rs`.

---

## فصل ۹: مدل خطا در Rust — panic! vs Result

فلسفهٔ Rust: خطاها **جزء type سیستم** هستند، نه مسیر پنهانی اجرا. دو مسیر وجود دارد:

### panic! — برای خطاهای «غیرقابل بازیابی»

```rust
fn index_or_die(v: &Vec<i32>, i: usize) -> i32 {
    v.get(i).copied().unwrap_or_else(|| panic!("اندیس {} خارج از محدوده است", i))
}
```

panic یعنی unwind (یا abort) و پایان thread فعلی. موقعیت درست: contract شکسته شده (array index، منطق غیرممکن)، نه خطای ورودی کاربر! با `RUST_BACKTRACE=1` اجرا کنید تا backtrace کامل ببینید. در OSهای embedded، panic = abort (با `panic = "abort"` در Cargo.toml).

### Result — برای خطاهای قابل هندل

```rust
enum Result<T, E> { Ok(T), Err(E) }

fn parse_number(s: &str) -> Result<i32, std::num::ParseIntError> {
    s.trim().parse::<i32>()
}

match parse_number("42") {
    Ok(n) => println!("عدد: {}", n),
    Err(e) => eprintln!("خطا: {}", e),
}
```

**اکسپلوریشن متدهای پرکاربرد:**

```rust
let r: Result<i32, &str> = Ok(5);
r.unwrap();          // panic اگر Err — برای تست/نمونه
r.expect("باید عدد باشد");  // مثل unwrap با پیام
r.unwrap_or(0);      // مقدار پیش‌فرض
r.unwrap_or_default();
r.unwrap_or_else(|e| { eprintln!("{}", e); 0 });
r.ok();              // Option<i32> — خطا دور ریخته می‌شود
r.err();             // Option<E>
r.map(|x| x * 2);    // map روی Ok
r.map_err(|e| MyErr::from(e));   // تبدیل خطا
r.and_then(|x| other(x));        // chaining (flat_map) روی Result
r.or(fallback);     // اگر Err بود جایگزین
```

### عملگر ? — مفصل

`?` «اگر Ok بود مقدار داخلش را بده، اگر Err بود returnِ Err کن» — یعنی propagation سه‌خطی را یک کاراکتری می‌کند:

```rust
// بدون ?:
fn read_len(path: &str) -> Result<usize, io::Error> {
    let content = match std::fs::read_to_string(path) {
        Ok(c) => c,
        Err(e) => return Err(e),
    };
    Ok(content.len())
}
// با ?:
fn read_len(path: &str) -> Result<usize, std::io::Error> {
    let content = std::fs::read_to_string(path)?;
    Ok(content.len())
}
```

جزئیات مهم:

- `?` فقط در توابعی که خودشان `Result` (یا `Option`) برمی‌گردانند کار می‌کند.
- `?` روی **`From`** برای تبدیل خطا استفاده می‌کند: اگر تابع `Result<_, MyError>` برگرداند و `From<io::Error> for MyError` implement شده باشد، `?` خودش تبدیل انجام می‌دهد — پایهٔ طراحی این است.
- `x.ok()?` ترکیب Option→Result را عالی می‌کند.
- در `main` هم می‌شود `fn main() -> Result<(), Box<dyn Error>>` نوشت و ? آزادانه زد!

### ترکیب Result و Option

خطای «فایل خوانده شد ولی خط نداشت» با Result بیان نمی‌شود؛ لایه‌بندی:

```rust
fn first_line_number(path: &str) -> Result<i32, Box<dyn std::error::Error>> {
    let content = std::fs::read_to_string(path)?;        // Result → ?
    let first = content.lines().next().ok_or("فایل خالی است")?;  // Option → Result → ?
    Ok(first.trim().parse::<i32>()?)
}
```

### thiserror و anyhow — مفهومی

دو crate پرکاربرد ecosystem (اینجا فقط مفهوم):

- **thiserror**: برای کتابخانه‌ها؛ با derive، enum خطای شما را می‌سازد: `#[derive(thiserror::Error)] enum AppError { #[from] Io(#[from] io::Error), ... }`.
- **anyhow**: برای اپلیکیشن‌ها؛ `anyhow::Result` با خطای type-erased (`anyhow::Error`) که هر خطایی را می‌گیرد و context اضافه می‌کند: `std::fs::read_to_string(p).context("خواندن فایل تنظیمات")?`.

قاعده: کتابخانه → خطای دقیق و typed؛ اپ → anyhow ساده.

### مقایسه با exception

| | exceptions (Java/Python) | Result (Rust) |
|---|---|---|
| زمان مشخص شدن | runtime، مسیر پنهانی | کامپایل، بخشی از امضا |
| فراموش‌کردن هندل | ممکن (runtime error) | غیرممکن (کامپایل اجازه نمی‌دهد) |
| هزینهٔ مسیر خطا | stack unwind | مقدار عادی enum — zero-cost |
| ابزار | try/catch/finally | `?` + combinators |

مثال‌ها: `ch09_result.rs`، `ch09_question.rs`، `ch09_combinators.rs`.

---
## فصل ۱۰: Ownership عملی و الگوها — Rc، Arc، Box، RefCell

گاهی مدل «یک مالک» به‌تنهایی زندگی را سخت می‌کند: گراف‌های دوردست، اشتراک داده بین threadها، یا نیاز به mutation از پشت reference فقط‌خواندنی. Rust برای این‌ها «smart pointer»ها دارد. جعبه‌ابزار را بشناسیم:

### Box<T> — مالکیت روی heap

`Box` مقدار را روی heap می‌گذارد؛ خودش فقط یک pointer است (۸ بایت). کاربردها: بازگشت‌های بازگشتی، typeهای بزرگ، و مهم‌تر از همه **trait object**: `Box<dyn Shape>`.

```rust
enum List {                          // بدون Box کامپایل نمی‌شود — سایز بی‌نهایت
    Cons(i32, Box<List>),
    Nil,
}
let l = List::Cons(1, Box::new(List::Cons(2, Box::new(List::Nil))));
```

### Rc<T> — Reference Counted (اشتراک فقط‌خواندنی، تک‌thread)

`Rc::clone(&x)` **کپی نیست؛ فقط شمارنده را زیاد می‌کند** (O(1)). وقتی آخرین `Rc` drop شود، مقدار آزاد می‌شود — مثل `shared_ptr` در C++ ولی بدون ضعفِ چرخهٔ مرجع (چون weak هم داریم: `Rc::downgrade` → `Weak<T>`).

```rust
use std::rc::Rc;
let a = Rc::new(String::from("سلام"));
let b = Rc::clone(&a);               // strong_count → 2
println!("{}", Rc::strong_count(&a)); // 2
```

کاربرد کلاسیک: گراف، چند «شاخه» که به یک node اشاره می‌کنند. محدودیت: `Rc` **Send نیست** (تک‌thread) — برای چند thread، `Arc` (Atomic Rc).

### Arc<T> — نسخهٔ thread-safe

`Arc` مثل Rc ولی با شمارشِ atomic. برای اشتراک بین threadها (فصل ۱۱). قاعده: Rc برای تک‌thread، Arc برای multi-thread — کامپایلر با trait `Send` اجازهٔ اشتباه نمی‌دهد.

### Cell / RefCell — Interior Mutability

قانون borrow گاهی «محدودکننده» است وقتی منطق برنامه تضمین می‌کند تداخلی وجود ندارد. Interior mutability یعنی mutation از پشت reference فقط‌خواندنی، ولی با یک مکانیزم امن:

- **Cell<T>**: فقط برای انواع `Copy`؛ get/set بدون borrow؛ بدون هزینهٔ ردیابی runtime.
- **RefCell<T>**: هر نوعی؛ قوانین borrow **در runtime** چک می‌شوند: `borrow()` و `borrow_mut()`؛ اگر قانون (یک mutable XOR چند immutable) شکسته شود، **panic در runtime**! به این می‌گویند «امنیت را از compile-time به runtime انتقال دادن».

```rust
use std::cell::RefCell;
let cell = RefCell::new(5);
{
    let mut m = cell.borrow_mut();   // قرض mutable
    *m += 1;
}                                    // قرض تمام شد
println!("{}", cell.borrow());       // 6
// let a = cell.borrow();
// let b = cell.borrow_mut();        // ⚠️ panic در runtime: already borrowed
```

الگوی معروف: `Rc<RefCell<T>>` — اشتراکِ چند‌به‌یک + امکان تغییر. در دنیای واقعی با `Arc<Mutex<T>>` (فصل ۱۱) برادر multi-thread خودش را می‌بینید.

### Deref coercion

وقتی `&Box<T>` را جایی می‌دهید که `&T` انتظار می‌رود، کامپایلر زنجیرهٔ `deref` را خودش صدا می‌زند: `&Box<String>` → `&String` → `&str`. این یعنی می‌توانید `Rc<String>` را مثل `&String` به تابعی که `&str` می‌گیرد بدهید. پیاده‌سازی:

```rust
struct MyBox<T>(T);
impl<T> std::ops::Deref for MyBox<T> {
    type Target = T;
    fn deref(&self) -> &T { &self.0 }
}
```

### جدول تصمیم‌گیری smart pointer

| نیاز | ابزار | نکته |
|---|---|---|
| مقدار بزرگ/بازگشتی روی heap | `Box<T>` | سایز معلوم، مالک واحد |
| trait object | `Box<dyn Trait>` | vtable |
| اشتراک فقط‌خواندنی، تک thread | `Rc<T>` | + `Weak` برای شکستن چرخه |
| اشتراک بین threadها | `Arc<T>` | Send/Sync |
| mutation از پشت & | `RefCell<T>` / `Cell<T>` | چک در runtime |
| mutation بین threadها | `Arc<Mutex<T>>` | فصل ۱۱ |

### مقایسه با C++ — در یک نگاه

| Rust | C++ | تفاوت کلیدی |
|---|---|---|
| `Box<T>` | `unique_ptr<T>` | move در Rust پیش‌فرض و کامپایل-چک |
| `Rc<T>`/`Arc<T>` | `shared_ptr<T>` | `Rc::clone` صریح (شمارنده)، `Arc` بدون نیاز به make_shared |
| `Weak<T>` | `weak_ptr<T>` | مشابه — شکستن چرخهٔ مرجع |
| `RefCell<T>` | بدون معادل مستقیم | چک قرض در runtime، به‌جای باگ |
| ownership move | `std::move` | در C++ انتقال صریح ولی «استفاده از مقدار منتقل‌شده» UB است؛ در Rust خطای کامپایل |

کوواریانت‌ها در دو خط: referenceها در Rust covariant هستند (`&'long T` جایی که `&'short T` می‌خواهند، اوکی است)؛ `Cell<T>`/بعضی موارد با `PhantomData` variance را می‌شکنند — این سطح عمق برای کار روزمره کافی است که بدانید مفهوم هست و compiler درست هندلش می‌کند.

مثال‌ها: `ch10_box.rs`، `ch10_rc.rs`، `ch10_refcell.rs`، `ch10_deref.rs`.

---

## فصل ۱۱: Concurrency — مفصل

شعار معروف: «Concurrency fearless» — چون data raceها در Rust **خطای کامپایل** هستند (در safe code).

### thread::spawn و join

```rust
use std::thread;
use std::time::Duration;

let handle = thread::spawn(|| {                  // closure داخل thread اجرا می‌شود
    for i in 1..=5 {
        println!("تردِ فرزند: شمارهٔ {}", i);
        thread::sleep(Duration::from_millis(50));
    }
});

for i in 1..=3 {
    println!("تردِ اصلی: شمارهٔ {}", i);
    thread::sleep(Duration::from_millis(50));
}

handle.join().unwrap();    // منتظر پایان ترد فرزند — Result برمی‌گرداند (panic در ترد → Err)
```

نکته: thread جدید وقتی main تمام شود کشته می‌شود؛ `join` یعنی «صبر کن».

### move closures — مالکیت به داخل ترد

اگر closure داده‌ای از scope بیرونی استفاده کند، کامپایلر می‌خواهد **مالکیت** را با `move` به ترد منتقل کنید، چون ترد ممکن است از عمر scope فعلی بیشتر زندگی کند:

```rust
let data = vec![1, 2, 3];
let handle = thread::spawn(move || println!("داده: {:?}", data));  // data مالکیتش رفت
// println!("{:?}", data);   // خطا — data منتقل شد
handle.join().unwrap();
```

بدون `move` و بدون lifetime مطمئن، کامپایلر خطای `closure may outlive the current function` می‌دهد.

### Send و Sync — چرا مهم‌اند

دو marker trait که کامپایلر برای هر type استنتاج می‌کند:

- **Send**: type می‌تواند «مالکیتش» بین threadها منتقل شود. (مثلاً `Rc` Send نیست؛ `Arc` هست.)
- **Sync**: `&T` می‌تواند بین threadها به اشتراک گذاشته شود (`T` Sync است اگر `&T` هم Send باشد). (`RefCell` Sync نیست؛ `Mutex` هست.)

این‌ها پایه‌ی «fearless concurrency»اند: اگر بخواهید `Rc` را به `thread::spawn` بدهید، **خطای کامپایل** می‌گیرید، نه race در production.

### Mutex و poisoning

```rust
use std::sync::{Arc, Mutex};
let counter = Arc::new(Mutex::new(0));
let mut handles = vec![];
for _ in 0..10 {
    let counter = Arc::clone(&counter);
    handles.push(thread::spawn(move || {
        let mut num = counter.lock().unwrap();   // Result چون ممکنه « poisoned » باشد
        *num += 1;
    }));                                          // lock با drop شدن num آزاد می‌شود (RAII)
}
for h in handles { h.join().unwrap(); }
println!("نتیجه: {}", *counter.lock().unwrap());   // همیشه 10 — تضمینی
```

**poisoning**: اگر تردی در حالی که lock را دارد panic کند، mutex «سم‌خورده» می‌شود و `lock()` خطای `PoisonError` می‌دهد؛ طراحی عمدی تا data نیمه‌مشخص منتشر نشود. `RwLock` برای سناریوی «خیلی خواندن، کم نوشتن»: `read()` و `write()`.

### الگوی Arc<Mutex<T>> — استاندارد اشتراک تغییرپذیر

```
Arc  → «چند دست به یک مقدار»
Mutex → «ولی یکی‌یکی»
```
همیشه با هم می‌آیند: Arc شمارش را انجام می‌دهد، Mutex ترتیب را. برای دادهٔ فقط‌خواندنی، `Arc<T>` تنها کافی است.

### channel — mpsc

ارتباط بدون قفل مشترک: multi-producer, single-consumer:

```rust
use std::sync::mpsc;
use std::thread;

let (tx, rx) = mpsc::channel();
for i in 0..3 {
    let tx = tx.clone();                    // هر تولیدکننده یک نسخه
    thread::spawn(move || {
        tx.send(format!("پیام {}", i)).unwrap();   // ownership پیام به کانال می‌رود
    });
}
drop(tx);                                   // ارسال‌کنندهٔ اصلی بسته شد
for msg in rx {                             // rx: Iterator — تا بسته‌شدن همهٔ txها
    println!("دریافت: {}", msg);
}
```

نکتهٔ ownership: `send` مقدار را **move** می‌کند — بعد از ارسال فرستنده دیگر به آن دسترسی ندارد؛ کامپایلر نمی‌گذارد «پیام را فرستادم و همینجا هم استفاده کردم» — خیلی از باگ‌های message-passing از بین می‌روند.

### data race که کامپایل نمی‌شود — ببینید و لذت ببرید

```rust
use std::rc::Rc;
use std::thread;

let data = Rc::new(Mutex::new(0));
let mut hs = vec![];
for _ in 0..5 {
    let d = Rc::clone(&data);
    hs.push(thread::spawn(move || {         // ⚠️ کامپایل نمی‌شود
        *d.lock().unwrap() += 1;
    }));
}
```

خطا: `` `Rc<Mutex<i32>>` cannot be sent between threads safely `` — چون `Rc` ارسال atomic ندارد و شمارنده خراب می‌شود. راه‌حل: `Arc`. این نمونهٔ عالی «خطای concurrency به‌جای race: خطای کامپایل» است.

### async — فقط مفهوم، خیلی کوتاه

threadها برای کارهای موازیِ CPU-محور مناسب‌اند؛ ولی برای ده‌ها هزار connection شبکه، thread برای هر کدام سنگین است. مدل async:

- آیندهٔ (Future) یک ماشین وضعیت است: «محاسبه‌ای که ممکن است هنوز آماده نباشد».
- `async fn` تابعی است که Future برمی‌گرداند؛ `.await` یعنی «صبر کن تا آماده شود، ولی thread را آزاد بگذار» (yield).
- Futureها **lazy**اند: تا `.await` نشوند هیچ نمی‌کنند!
- executor (مثل tokio) مسئول زمان‌بندی و اجرای هزاران task روی تعداد کمی thread است.
- state machineها در compile-time ساخته می‌شوند؛ بدون allocation per task (zero-cost روحیهٔ Rust).

در این بسته async code نداریم چون بدون crate خارجی عملاً کاربردی نیست؛ مفهوم برای ورود به tokio کافی است.

مثال‌ها: `ch11_threads.rs`، `ch11_mutex.rs`، `ch11_channel.rs`، `ch11_data_race_error.md`.

---
## فصل ۱۲: Closures، Iterators و Idioms حرفه‌ای

### Closures — توابع بی‌نام که محیط را «می‌گیرند»

```rust
let factor = 3;
let multiply = |x: i32| x * factor;         // closure — factor را capture کرد
println!("{}", multiply(5));                 // 15
let mut count = 0;
let mut inc = || count += 1;                 // mutable capture
inc(); inc();
println!("{}", count);                       // 2
```

سه «طول عمر» برای capture که با سه trait بیان می‌شود:

| trait | معنا | چه captureی | مثال |
|---|---|---|---|
| `FnOnce` | یک بار صدا زده می‌شود | مصرف مقدار (move) | `|| drop(data)` |
| `FnMut` | چند بار، تغییر state | mutable borrow | شمارنده |
| `Fn` | هر تعداد، هم‌زمان | immutable borrow | فقط خواندن |

هر closure به‌قدر نیاز کمترینِ این‌ها را implement می‌کند (اگر captureهایش اجازه بدهند). وقتی یک closure را در جایی می‌گذارید، bound آن trait تعیین می‌کند چه closureهایی قبول است.

```rust
fn apply<F: Fn(i32) -> i32>(f: F, v: i32) -> i32 { f(v) }
fn apply_once<F: FnOnce() -> String>(f: F) -> String { f() }
```

`move` با closure: `move || ...` مالکیت captureها را می‌گیرد — لازمهٔ threadها (فصل ۱۱).

نکته: closure type بی‌نام است؛ برای ذخیره در struct باید یا generic باشد یا `Box<dyn Fn(i32)->i32 + 'a>`.

### Iterators — مفصل

iterator یک «شیء lazy» با یک متد است:

```rust
trait Iterator {
    type Item;
    fn next(&mut self) -> Option<Self::Item>;   // فقط این!
}
```

سه نقطهٔ شروعِ پیمایش (اینها را گاهی با هم اشتباه می‌گیرند):

| فراخوانی | نوع | مالکیت | Item |
|---|---|---|---|
| `v.iter()` | `std::slice::Iter` | قرض | `&T` |
| `v.iter_mut()` | `IterMut` | قرضِ mutable | `&mut T` |
| `v.into_iter()` | `IntoIter` | **مصرف Vec** | `T` (برای `&v` → `&T`) |

**Adaptors** — iteratorهای جدید می‌سازند (lazy، هیچ کاری نمی‌کنند تا مصرف شود):

```rust
let v = vec![1, 2, 3, 4, 5, 6];
let doubled: Vec<i32> = v.iter()
    .map(|x| x * 2)               // adaptor — تودرتو ذخیره نمی‌شود
    .filter(|x| **x % 3 == 0)     // adaptor — توجه: x: &&i32
    .collect();                   // consumer — اینجاست کار انجام می‌شود
```

**Consumers**: `collect()`، `sum()`، `count()`، `max()`، `any()`، `all()`، `find()`، `for_each()`، `fold()`، `reduce()`.

**زوج‌کردن**: `zip`:

```rust
let names = ["راست", "کبریت"];
let nums = [1, 2];
let pairs: Vec<(&str, i32)> = names.iter().zip(nums.iter()).collect();
```

**collect با چند خروجی مختلف**: چون `collect` generic است روی `FromIterator`، می‌توانید به `Vec`، `String`، `HashMap`، `HashSet` و حتی `Result<Vec<_>, _>` تبدیل کنید:

```rust
let joined: String = words.iter().map(|w| w.to_uppercase()).collect();
let parsed: Result<Vec<i32>, _> = ["1", "2", "x"].iter().map(|s| s.parse::<i32>()).collect();
// → Err: اولین خطا — الگوی معروف «همه یا هیچ»
let map: HashMap<_, _> = pairs.into_iter().collect();   // از Iterator<Item=(K,V)>
```

### Lazy بودن — با چشم ببینیم

```rust
let it = [1, 2, 3].iter().map(|x| { println!("دیده شد: {}", x); x * 2 });
println!("هیچی چاپ نشد هنوز!");               // چون collect نشده
let v: Vec<_> = it.collect();                  // حالا «دیده شد» چاپ می‌شود
```

این همان zero-cost abstraction است: زنجیرهٔ adaptorها به حلقهٔ for دستی کامپایل می‌شود، بدون تخصیصِ واسط.

### Iterator در برابر index — و performance

```rust
// ۱) حلقهٔ index — راحت اشتباه کنی، bound-check
let mut sum = 0;
for i in 0..v.len() { sum += v[i]; }
// ۲) iterator — bound-check خودکار حذف می‌شود، هم‌ارز کد C
let sum2: i32 = v.iter().sum();
```

benchmarkهای معروف: زنجیرهٔ iterator معمولاً **هم‌سرعت یا سریع‌تر** از حلقهٔ دستی است (به لطف حذف bound-check و loop fusion). ضمناً `iter()` روی `Vec` borrow می‌کند، پس بعدش Vec را دارید.

پیاده‌سازی iterator برای type خودتان:

```rust
struct Counter { count: u32 }
impl Iterator for Counter {
    type Item = u32;
    fn next(&mut self) -> Option<u32> {
        if self.count >= 3 { None } else { self.count += 1; Some(self.count) }
    }
}
// حالا همهٔ adaptorها مجانی است:
let s: u32 = Counter { count: 0 }.zip(Counter { count: 0 }).map(|(a, b)| a * b).sum();
```

### Idioms و الگوهای طراحی Rust

**Builder pattern** — وقتی struct فیلدهای اختیاری زیاد دارد:

```rust
pub struct Server { host: String, port: u16, timeout: Option<u32> }
pub struct ServerBuilder { host: String, port: u16, timeout: Option<u32> }
impl Server {
    pub fn builder(host: &str) -> ServerBuilder {
        ServerBuilder { host: host.to_string(), port: 80, timeout: None }
    }
}
impl ServerBuilder {
    pub fn port(mut self, p: u16) -> Self { self.port = p; self }   // consuming self
    pub fn timeout(mut self, t: u32) -> Self { self.timeout = Some(t); self }
    pub fn build(self) -> Server { Server { host: self.host, port: self.port, timeout: self.timeout } }
}
let s = Server::builder("localhost").port(8080).timeout(30).build();
```

**Newtype** — type ایمنِ تک‌فیلدی: `struct Meters(f64)` — جلوگیری از قاطی‌شدن واحدها و پیاده‌سازی trait برای type بیگانه (بلاک قانون coherence را دور می‌زند).

**Typestate** — مفهومی: وضعیت را در type محبوس کنید تا فراخوانی متدهای نامعتبر **خطای کامپایل** شود؛ مثلاً `File<Open>` فقط متد `close` دارد و `File<Closed>` فقط `open`. state machine در سیستم type.

### مقایسهٔ نهایی Rust با C++/Go/Swift

| ویژگی | Rust | C++ | Go | Swift |
|---|---|---|---|---|
| مدیریت حافظه | ownership + borrow (compile) | دستی/RAII/SMART | GC | ARC (ref-count) |
| data race | خطای کامپایل | UB در runtime | خطای runtime (rarely detected) | معمولاً بررسی runtime |
| صفر بودن overhead abstraction | بله (monomorphization) | بله (templates) | نسبتاً | نسبی (generics ارزش‌محور) |
| error handling | `Result` + `?` | exceptions | error values | Result/throws |
| ابزار build | cargo (یکپارچه) | cmake/meson/… | go build | swift package |
| سرعت compile | متوسط | کند | خیلی سریع | متوسط |
| nullable | بدون null (Option) | optional* | nil | Optional |
| learning curve | تند (borrow checker) | تند (کل زبان) | ملایم | متوسط |
| concurrency | thread + async + Send/Sync | std::thread + book | goroutine | structured concurrency |

خلاصهٔ فلسفی: Rust «درست» بودن را از runtime به compile-time منتقل می‌کند؛ هزینه‌اش سخت‌گیری کامپایلر است، سودش این است که وقتی برنامه کامپایل شد، کلاس بزرگی از باگ‌ها دیگر وجود ندارند.

مثال‌ها: `ch12_closures.rs`، `ch12_iterators.rs`، `ch12_idioms.rs`.

---

## جمع‌بندی و ادامهٔ مسیر

شما حالا مدل ذهنی Rust را دارید: ownership برای مالکیت، borrow برای قرض، lifetime برای تضمین قرض، trait برای abstraction، Result برای خطا و Send/Sync برای concurrency. مسیر بعدی:

1. پروژه‌های این بسته را بسازید (todo → shell → OS).
2. کتاب [The Rust Programming Language](https://doc.rust-lang.org/book/) را بخوانید (فصل‌های 13 و 15 و 17 مکمل خوبی‌اند).
3. با cargo clippy و cargo fmt کار کنید — فرهنگ Rust کیفیت کد را جدی می‌گیرد.
4. [Rustlings](https://github.com/rust-lang/rustlings) برای تمرین عضله‌ای عالی است.

سوالی که همیشه از خودتان بپرسید: « این مقدار الان **مالک کیست** و **تا کی زنده است**؟ » — اگر بتوانید جواب بدهید، Rust برایتان دیگر ترسناک نیست. 🦀
