// فصل ۸ — Vec: capacity، رشد amortized و دسترسی امن
// rustc -A dead_code ch08_vec.rs && ./ch08_vec

fn main() {
    // ساختن به چهار روش
    let v1: Vec<i32> = Vec::new(); // خالی — هیچ تخصیصی
    let v2 = vec![1, 2, 3]; // با مقادیر اولیه
    let v3: Vec<i32> = (10..13).collect(); // از iterator
    let v4: Vec<i32> = Vec::with_capacity(100); // تخصیص اولیه
    println!("v1.len={} v2={:?} v3={:?}", v1.len(), v2, v3);
    println!("v4: len={} capacity={}", v4.len(), v4.capacity());

    // رشد amortized — ببینیم capacity چه می‌شود:
    let mut grow = Vec::new();
    let mut prev_cap = 0;
    for i in 0..=20 {
        grow.push(i);
        let cap = grow.capacity();
        if cap != prev_cap {
            println!("len={:>2} → capacity {} (reallocation!)", grow.len(), cap);
            prev_cap = cap;
        }
    }
    // خروجی نشان می‌دهد ظرفیت تقریباً دوتایی می‌شود؛ push میانگین O(1)

    // reserve — جلوگیری از reallocate پی‌درپی:
    let mut big: Vec<i32> = Vec::new();
    big.reserve(1000);
    println!("بعد از reserve(1000): capacity = {}", big.capacity());

    // دسترسی:
    let v = vec![10, 20, 30];
    let first = &v[0]; // panic اگر خارج از محدوده
    let maybe = v.get(5); // Option — امن
    println!("first = {}، get(5) = {:?}", first, maybe);

    // پیمایش سه‌گانه:
    let mut nums = vec![1, 2, 3];
    for n in &nums {
        print!("{} ", n); // &i32 — قرض
    }
    println!();
    for n in &mut nums {
        *n *= 10; // &mut — تغییر
    }
    println!("{:?}", nums);
    for n in nums {
        print!("{} ", n); // ownership — nums مصرف شد
    }
    println!(" (nums مصرف شد)");

    // ترکیب با iterator:
    let evens: Vec<i32> = (0..10).filter(|x| x % 2 == 0).collect();
    println!("زوج‌ها = {:?}", evens);

    // حذف و جایگزینی:
    let mut stack = vec![1, 2, 3, 4, 5];
    let last = stack.pop();
    println!("pop → {:?}، len = {}", last, stack.len());
    stack.remove(0);
    println!("بعد از remove(0): {:?}", stack);
    stack.truncate(2);
    println!("بعد از truncate(2): {:?}", stack);

    // insert در وسط — O(n) چون شیفت می‌دهد:
    let mut ins = vec![1, 3];
    ins.insert(1, 2);
    println!("بعد از insert: {:?}", ins);

    // retain — فیلتر درجا:
    let mut nums2: Vec<i32> = (0..10).collect();
    nums2.retain(|x| *x % 3 == 0);
    println!("مضرب‌های ۳: {:?}", nums2);

    // sort و dedup:
    let mut messy = vec![3, 1, 4, 1, 5, 9, 2, 6];
    messy.sort();
    messy.dedup();
    println!("مرتب و بدون تکرار: {:?}", messy);
}
