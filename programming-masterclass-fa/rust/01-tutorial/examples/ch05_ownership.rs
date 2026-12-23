// فصل ۵ — ownership: move، clone، copy و توابع
// rustc -A dead_code ch05_ownership.rs && ./ch05_ownership

fn take_ownership(s: String) {
    // مالکیت String وارد تابع شد
    println!("تابع مالک شد: {}", s);
} // s اینجا drop می‌شود → heap آزاد

fn give_back(s: String) -> String {
    s // مالکیت برمی‌گردد به caller
}

fn consume_vec(v: Vec<i32>) -> i32 {
    v.iter().sum() // v در پایان تابع drop می‌شود
}

fn main() {
    // scope و drop
    {
        let s = String::from("موقتی");
        println!("داخل scope: {}", s);
    } // s اینجا drop شد — کد زیر اگر از s استفاده می‌کرد کامپایل نمی‌شد

    // move semantics
    let s1 = String::from("hello");
    let s2 = s1; // MOVE — s1 دیگر معتبر نیست
    // println!("{}", s1); // ⚠️ خطا: borrow of moved value: `s1`
    println!("s2 = {}", s2);

    // clone — کپی عمیقِ صریح
    let s3 = String::from("hello");
    let s4 = s3.clone(); // بافر heap هم کپی شد — هر دو زنده
    println!("s3 = {} و s4 = {} (هر دو زنده)", s3, s4);

    // copy — انواع ساده
    let x = 42;
    let y = x; // COPY — x زنده می‌ماند
    println!("x = {} y = {}", x, y);

    // آرایهٔ اعداد هم Copy است (تا 32 عضو):
    let a = [1, 2, 3];
    let b = a;
    println!("a = {:?} b = {:?}", a, b);

    // ولی Vec<String> نه:
    let v1 = vec![String::from("یک"), String::from("دو")];
    let v2 = v1; // move
    // println!("{:?}", v1); // ⚠️ خطا: use of moved value
    println!("v2 = {:?}", v2);

    // توابع و مالکیت
    let s = String::from("به تابع می‌روم");
    take_ownership(s);
    // println!("{}", s); // ⚠️ خطا — s مال نیست

    let s = String::from("برگرد");
    let s = give_back(s); // رفت و برگشت — shadowing
    println!("برگشت: {}", s);

    let v = vec![1, 2, 3, 4];
    let sum = consume_vec(v);
    println!("مجموع = {}", sum);

    // الگوی idiom: تبدیل و بازگرداندن
    let raw = "  Rust  ";
    let clean = raw.trim().to_string();
    println!("[{}]", clean);
}
