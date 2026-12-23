// فصل ۳ — String vs &str به‌صورت عملی
// rustc -A dead_code ch03_strings.rs && ./ch03_strings
fn main() {
    // &str — رشتهٔ literal، داخل باینری، 'static
    let literal: &str = "سلام";
    // String — مالکِ بافر heap
    let mut owned: String = String::from("سلام");
    owned.push_str(" دنیا"); // رشد روی heap
    owned.push('!');
    println!("owned = {}", owned);

    // len = بایت، نه کاراکتر (UTF-8)
    println!("len(\"hello\") = {}", "hello".len()); // 5
    println!("len(\"سلام\") = {}", "سلام".len()); // 8 → هر حرف ۲ بایت

    // indexing مستقیم وجود ندارد:
    // let c = literal[0]; // خطای کامپایل: strings cannot be indexed by {integer}

    // پیمایش درست:
    for (i, ch) in literal.char_indices() {
        println!("بایت {} → کاراکتر {}", i, ch);
    }

    // slices از String بر حسب بایت — مراقب مرز کاراکترها باشید!
    // بایت 0..6 شامل حروف فارسی ۳تای اول است (هر کدام 2 bytes)
    let eng = "hello world";
    let hello: &str = &eng[0..5];
    println!("slice انگلیسی = {}", hello);
    // این یکی panic می‌کند چون وسط کاراکتر می‌برد:
    // let bad = &literal[0..3]; // panicked: byte index 3 is not a char boundary

    // تبدیل‌ها
    let s2 = literal.to_string(); // &str → String (کپی)
    let s3 = literal.to_owned(); // همان کار
    let s4: String = String::from(literal);
    println!("سه نسخهٔ مالک: {} {} {}", s2.len(), s3.len(), s4.len());

    // concat: + فقط String + &str
    let mut greet = String::from("سلام");
    greet = greet + " " + "دنیا"; // greet در هر + move و بازسازی می‌شود
    println!("greet = {}", greet);

    // format! — بهتر برای ترکیب چندتایی: هیچ پارامتری مصرف نمی‌شود
    let f = format!("{} — {} — {}", literal, owned, "پایان");
    println!("format = {}", f);

    // توابع باید &str بگیرند (idiom) — String هم قبول است:
    fn word_count(s: &str) -> usize {
        s.split_whitespace().count()
    }
    println!("word_count(literal) = {}", word_count(literal));
    println!("word_count(owned)   = {}", word_count(&owned)); // deref coercion
}
