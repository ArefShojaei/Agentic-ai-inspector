# فصل ۶ — «این کد کامپایل نمی‌شود و چرا؟» (خطاهای lifetime)

## مثال ۱ — خروجی با lifetime نامشخص

```rust
fn longest(x: &str, y: &str) -> &str {
    if x.len() > y.len() { x } else { y }
}
```

خطا:

```text
error[E0106]: missing lifetime specifier
 --> src/main.rs:1:33
  |
1 | fn longest(x: &str, y: &str) -> &str {
  |               ----     ----     ^ expected named lifetime parameter
  |
  = help: this function's return type contains a borrowed value,
          but the signature does not say whether it is borrowed from `x` or `y`
```

**چرا؟** خروجی گاهی از `x` و گاهی از `y` می‌آید؛ کامپایلر نمی‌تواند رابطهٔ عمر ورودی/خروجی را حدس بزند (قوانین elision فقط با «یک» ورودی یا `&self` کار می‌کنند). **راه‌حل:**

```rust
fn longest<'a>(x: &'a str, y: &'a str) -> &'a str {
    if x.len() > y.len() { x } else { y }
}
```

---

## مثال ۲ — استفاده از خروجی بعد از مرگ یکی از ورودی‌ها

```rust
fn main() {
    let s1 = String::from("بلند");
    let result;
    {
        let s2 = String::from("کوتاه ولی دیر");
        result = longest(&s1, &s2);
    }
    println!("{}", result);
}

fn longest<'a>(x: &'a str, y: &'a str) -> &'a str {
    if x.len() > y.len() { x } else { y }
}
```

خطا:

```text
error[E0597]: `s2` does not live long enough
  |
  |         result = longest(&s1, &s2);
  |                                    ^^ borrowed value does not live long enough
  |     }
  |     - `s2` dropped here while still borrowed
  |     println!("{}", result);
  |                    ------ borrow later used here
```

**چرا؟** `result` از type `&'a str` با `'a` = اشتراک عمرِ `s1` و `s2` است؛ `s2` زودتر مرده. **راه‌حل:** scope `s2` را بزرگ‌تر کنید، یا خروجی را `String` کنید (مالک).

---

## مثال ۳ — struct که بیشتر از منبعش زنده بماند

```rust
struct Excerpt<'a> { part: &'a str }

fn main() {
    let e;
    {
        let s = String::from("موقت");
        e = Excerpt { part: &s };
    }
    println!("{}", e.part);
}
```

خطا: `` `s` does not live long enough `` — `e` باید تا آخرِ `main` زنده باشد ولی منبعش در scope داخلی مرده.
**راه‌حل:** struct مالک را نگه دارد (`part: String`) یا scope منبع را باز کنید.

---

## مثال ۴ — روش اشتباه «'static می‌گذارم تا ساکت شود»

```rust
fn pick(s: &str) -> &'static str {
    "یک متن literal"
}
// این کامپایل می‌شود چون خروجی از literalِ باینری است.
// ولی این یکی نه:
fn bad(s: &str) -> &'static str {
    // Box::leak(s.to_string().into_boxed_str())  // ترفند خطرناک: leak واقعی حافظه!
    unreachable!()
}
```

**درس:** 'static «جادوی طول عمر» نیست؛ فقط برای داده‌هایی که واقعاً کل برنامه زنده‌اند (literalها) درست است. `Box::leak` حافظه را عمداً برای همیشه نگه می‌دارد — فقط در startupهای خاص (مثلاً config سراسری) قابل قبول است.
