// فصل ۳ — tuple، array و slice
// rustc -A dead_code ch03_tuples.rs && ./ch03_tuples
fn main() {
    // tuple — انواع ناهمگون
    let person: (&str, i32, bool) = ("سارا", 30, true);
    println!("نام: {}، سن: {}", person.0, person.1);

    // destructuring
    let (name, age, active) = person;
    println!("{} {} ساله — فعال: {}", name, age, active);

    // تاپل‌های تو در تو و بازگشتی
    let (a, (b, c)) = (1, (2, 3));
    println!("a={} b={} c={}", a, b, c);

    // array — طول ثابت، روی stack
    let arr: [i32; 5] = [1, 2, 3, 4, 5];
    let zeros = [0u8; 4]; // ۴ تا صفر
    println!("arr = {:?}، zeros = {:?}", arr, zeros);
    println!("نوع [i32;5] — طول جزو type است");

    // slice — قرضِ بدون مالکیت از بخشی از داده
    let slice: &[i32] = &arr[1..4]; // عناصر 1,2,3
    println!("slice = {:?} (len={})", slice, slice.len());
    let all: &[i32] = &arr[..]; // کل
    let from: &[i32] = &arr[2..];
    println!("all = {:?}، from = {:?}", all, from);

    // تابعی که slice می‌گیرد — هم آرایه هم Vec را قبول می‌کند
    fn sum_slice(s: &[i32]) -> i32 {
        let mut t = 0;
        for x in s {
            t += x;
        }
        t
    }
    let v = vec![10, 20, 30];
    println!("sum(arr) = {}", sum_slice(&arr));
    println!("sum(v)   = {}", sum_slice(&v)); // Vec با deref coercion به slice تبدیل می‌شود

    // دسترسی امن با get
    println!("arr.get(2) = {:?}، arr.get(99) = {:?}", arr.get(2), arr.get(99));
    // arr[99] → panic در runtime (هر دو build)

    // swap — الگوی ساده برای دیدن mutability
    let mut p = (1, 2);
    p.0 = p.1;
    println!("بعد از دستکاری: {:?}", p);
}
