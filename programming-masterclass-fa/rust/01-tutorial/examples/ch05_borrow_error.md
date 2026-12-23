# فصل ۵ — «این کد کامپایل نمی‌شود و چرا؟»

## مثال ۱ — هم‌زمانی immutable و mutable borrow

```rust
fn main() {
    let mut v = vec![1, 2, 3];
    let first = &v[0];   // immutable borrow از v
    v.push(4);           // mutable borrow
    println!("اولین عنصر = {}", first);
}
```

خطای کامپایل:

```text
error[E0502]: cannot borrow `v` as mutable because it is also borrowed as immutable
 --> src/main.rs:4:5
  |
3 |     let first = &v[0];
  |                  - immutable borrow occurs here
4 |     v.push(4);
  |     ^^^^^^^^^ mutable borrow occurs here
5 |     println!("اولین عنصر = {}", first);
  |                               ----- immutable borrow later used here
```

**چرا؟** `push` ممکن است Vec را reallocate کند (وقتی capacity پر است). آن‌وقت `first` به حافظهٔ قدیمیِ آزادشده اشاره می‌کند — دقیقاً **use-after-free**. C++ همین کد را بی‌سروصدا می‌پذیرد و UB می‌دهد؛ Rust کامپایل نمی‌کند.

**راه‌حل‌ها:**
۱. ترتیب را عوض کنید — اول `println!`، بعد `push`:

```rust
let first = &v[0];
println!("اولین عنصر = {}", first);  // آخرین استفادهٔ first
v.push(4);                           // حالا اوکی
```

۲. مقدار را کپی کنید (i32 خودش Copy است):

```rust
let first = v[0];      // copy — نه borrow
v.push(4);
println!("اولین عنصر = {}", first);
```

۳. از API مناسب استفاده کنید: `v.first()` → `Option<&i32>` و بعد `push` بعد از مصرف.

---

## مثال ۲ — استفاده از متغیر منتقل‌شده (use of moved value)

```rust
fn main() {
    let s1 = String::from("hello");
    let s2 = s1;
    println!("{}, {}", s1, s2);
}
```

خطا:

```text
error[E0382]: borrow of moved value: `s1`
 --> src/main.rs:4:24
  |
3 |     let s2 = s1;
  |              -- value moved here
4 |     println!("{}, {}", s1, s2);
  |                        ^^ value borrowed here after move
```

**چرا؟** String بافر heap دارد؛ assignment فقط pointer/len/cap را کپی می‌کند و برای جلوگیری از double-free مالکیت move می‌شود. **راه‌حل:** `let s2 = s1.clone();` یا `println!("{}", s2)` فقط.

---

## مثال ۳ — برگرداندن reference به متغیر محلی (dangling reference)

```rust
fn dangle() -> &String {
    let s = String::from("hello");
    &s
}
```

خطا:

```text
error[E0106]: missing lifetime specifier
 --> expected named lifetime parameter
help: this function's return type contains a borrowed value,
      but there is no value for it to be borrowed from
```

**چرا؟** `s` با پایان تابع drop می‌شود؛ reference برگشتی آویزان می‌شود. **راه‌حل:** `fn dangle() -> String { s }` — خود مقدار را برگردانید.

---

## مثال ۴ — struct update و move فیلد

```rust
struct User { name: String, email: String }
fn main() {
    let u = User { name: "م".into(), email: "m@x".into() };
    let u2 = User { email: "new@x".into(), ..u };
    println!("{:?}", u.name);
}
```

**چرا؟** `..u` فیلد `name` (غیر-Copy) را **move** می‌کند به `u2`؛ دیگر در `u` نیست. **راه‌حل:** `println!("{:?}", u2.name)` یا قبل از struct update، `u.name.clone()`.

---

## مثال ۵ — دو mutable borrow همزمان

```rust
fn main() {
    let mut s = String::from("hello");
    let r1 = &mut s;
    let r2 = &mut s;
    r1.push('a');
    r2.push('b');
}
```

خطا: `cannot borrow `s` as mutable more than once at a time` — چون دو writer هم‌زمان یعنی data race در تک‌thread. **راه‌حل:** scope بدهید:

```rust
{
    let r1 = &mut s;
    r1.push('a');
}
let r2 = &mut s;
r2.push('b');
```
