// فصل ۶ — lifetime: syntax، elision و 'static
// rustc -A dead_code ch06_lifetime.rs && ./ch06_lifetime

// بدون lifetime این تابع کامپایل نمی‌شود — دو ورودی، کامپایلر نمی‌داند خروجی از کدام است
fn longest<'a>(x: &'a str, y: &'a str) -> &'a str {
    // 'a یعنی: خروجی حداکثر تا حدی زنده است که «هر دو» ورودی زنده‌اند
    if x.len() > y.len() {
        x
    } else {
        y
    }
}

// وقتی خروجی فقط از یک ورودی است، lifetime فقط به همان وصل می‌شود
fn attach<'a, 'b>(prefix: &'a str, suffix: &'b str) -> &'a str {
    // پسِ نداشتن suffix مهم نیست
    let _ = suffix;
    prefix
}

// قوانین elision — این بدون annotation کار می‌کند:
fn first_word(s: &str) -> &str {
    // قانون ۲: فقط یک ورودی reference → خروجی همان lifetime
    s.split_whitespace().next().unwrap_or("")
}

fn main() {
    let s1 = String::from("رشتهٔ بلندتر");
    let s2 = "کوتاه";

    // نتیجهٔ longest محدود به عمر «کوتاه‌ترِ» دو ورودی است:
    let r = longest(&s1, s2);
    println!("بلندتر: {}", r);

    // اکنون مثال عمر نابرابر — اگر s2 داخل scope کوچک‌تر بود، r بیرون قابل استفاده نبود:
    {
        let s2 = String::from("کوچک‌تر");
        let r2 = longest(s1.as_str(), &s2);
        println!("داخل scope: {}", r2);
    } // r2 و قرضِ s2 اینجا منقضی شدند

    // attach — خروجی از عمر ورودی اول می‌آید:
    let p = String::from("سلام");
    let result;
    {
        let sfx = String::from("موقت");
        result = attach(&p, &sfx);
    } // sfx مرده ولی خروجی به p وصل است → اوکی!
    println!("attach result: {}", result);

    // 'static — رشتهٔ literal در باینری زندگی می‌کند
    let s: &'static str = "برنامهٔ من";
    println!("'static: {}", s);

    // مثال از elision در متد (قانون ۳): به خودش وصل است
    struct Wrapper(String);
    impl Wrapper {
        fn inner(&self) -> &str { // خروجی lifetimeِ self را می‌گیرد — بدون نوشتن
            &self.0
        }
    }
    let w = Wrapper(String::from("درون"));
    println!("inner = {}", w.inner());
}
