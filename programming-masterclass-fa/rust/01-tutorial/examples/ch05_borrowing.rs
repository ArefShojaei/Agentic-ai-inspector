// فصل ۵ — borrowing: & و &mut و قوانین XOR
// rustc -A dead_code ch05_borrowing.rs && ./ch05_borrowing

fn calc_len(s: &String) -> usize {
    // فقط قرض گرفته‌ایم — نه مالک
    s.len()
} // قرض تمام می‌شود ولی s آزاد نمی‌شود چون مال ما نبود

fn append_world(s: &mut String) {
    s.push_str(" دنیا"); // از پشت قرضِ mutable تغییر می‌دهیم
}

fn main() {
    let mut s = String::from("سلام");

    // چند قرضِ فقط‌خواندنی همزمان — مجاز
    let l1 = calc_len(&s);
    let r1 = &s;
    let r2 = &s;
    println!("len = {}، r1 = {}، r2 = {}", l1, r1, r2);
    // اینجا آخرین استفادهٔ r1 و r2 است → قرض‌ها تمام شدند (NLL)

    // حالا یک قرض mutable — مجاز چون قرض‌های قبلی «تمام» شده‌اند
    append_world(&mut s);
    println!("بعد از append: {}", s);

    // قانون XOR: نمی‌توان هم‌زمان mutable و immutable داشت:
    let mut v = vec![1, 2, 3];
    {
        let r = &v; // immutable borrow
        println!("قبل از push: {:?}", r);
    } // r اینجا drop می‌شود → قرض تمام
    v.push(4); // بدون خطا — چون قبل از push آخرین استفادهٔ r بوده
    println!("بعد از push: {:?}", v);

    // اگر ترتیب عوض شود خطاست:
    // let r = &v[0];
    // v.push(5);          // ⚠️ خطا: cannot borrow `v` as mutable
    // println!("{}", r);

    // قرض از slice — ابزار عادی
    let words: Vec<&str> = s.split_whitespace().collect();
    println!("کلمات: {:?}", words);

    // ترکیب قرض mutable و درست کردن sub-قرض:
    let mut arr = [5, 3, 1, 4];
    arr.sort(); // &mut self
    println!("مرتب: {:?}", arr);

    // dangling reference وجود ندارد — این کامپایل نمی‌شود:
    // fn dangle() -> &String {
    //     let s = String::from("x");
    //     &s               // ⚠️ cannot return reference to local variable
    // }
    // راه‌حل: خود String برگردان.

    // معیار انتخاب ارجاع در متدها: همان منطق توابع
    let mut text = String::from("  space  ");
    let trimmed_len = text.trim().len(); // &str قرض از text
    println!("طول بدون فاصله = {}", trimmed_len);
    text.clear(); // &mut — قبلاً آخرین استفادهٔ قرض بوده، اوکی
}
