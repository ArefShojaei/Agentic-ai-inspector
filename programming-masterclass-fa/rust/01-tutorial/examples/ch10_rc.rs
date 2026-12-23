// فصل ۱۰ — Rc: reference counting و Weak (تک‌thread)
// rustc -A dead_code ch10_rc.rs && ./ch10_rc
// Rc فقط برای یک thread است — برای چند thread → Arc (فصل ۱۱)

use std::cell::RefCell;
use std::rc::{Rc, Weak};

#[derive(Debug)]
struct Node {
    value: i32,
    // چند node می‌توانند به یک فرزند اشاره کنند:
    // RefCell چون بعد از ساختِ Rc دیگر &mut گرفتن ممکن نیست (فصل ۱۰ — interior mutability)
    children: RefCell<Vec<Rc<Node>>>,
    // Weak برای ارجاع به والد — چرخهٔ مرجع را نمی‌سازد
    parent: Weak<Node>,
}

fn main() {
    // شمارش reference:
    let a = Rc::new(String::from("دادهٔ مشترک"));
    println!("count بعد از ساخت = {}", Rc::strong_count(&a)); // 1
    let b = Rc::clone(&a); // فقط شمارنده +۱ — کپیِ داده نیست!
    let c = Rc::clone(&a);
    println!("count با ۳ دست = {}", Rc::strong_count(&a)); // 3
    println!("{} — همه یک بافر heap را می‌بینند", b);
    drop(c);
    println!("بعد از drop یک دست = {}", Rc::strong_count(&a)); // 2

    // گراف والد/فرزند — کلاسیک‌ترین کاربرد Rc + Weak:
    let parent = Rc::new(Node {
        value: 1,
        children: RefCell::new(Vec::new()),
        parent: Weak::new(),
    });
    let child_rc = Rc::new(Node {
        value: 2,
        children: RefCell::new(Vec::new()),
        parent: Rc::downgrade(&parent), // Weak — جلوی memory leak از چرخه را می‌گیرد
    });

    // ساخت ارتباط دوطرفه:
    // Rc::get_mut اینجا جواب نمی‌دهد چون Weak والد زنده است → RefCell (الگوی Rc<RefCell<T>>)
    parent.children.borrow_mut().push(Rc::clone(&child_rc));

    // از فرزند به والد با upgrade (ممکن است والد مرده باشد):
    if let Some(p) = child_rc.parent.upgrade() {
        println!("والد فرزند مقدار دارد: {}", p.value);
    } else {
        println!("والد آزاد شده");
    }
    println!("strong_count والد = {}", Rc::strong_count(&parent));
    println!("strong_count فرزند = {}", Rc::strong_count(&child_rc));
    println!("تعداد فرزندان والد = {}", parent.children.borrow().len());

    // Weak مرده → upgrade → None:
    let weak: Weak<String> = Rc::downgrade(&a);
    drop(a);
    drop(b);
    // آخرین strong رفت → بافر آزاد شد
    println!("بعد از drop همه: upgrade = {:?}", weak.upgrade()); // None
    println!("weak_count = {}", weak.weak_count());
}
