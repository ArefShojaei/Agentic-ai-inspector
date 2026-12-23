// فصل ۶ — lifetime در struct و enum
// rustc -A dead_code ch06_struct_lifetime.rs && ./ch06_struct_lifetime

// struct که reference نگه می‌دارد باید lifetime داشته باشد:
struct Excerpt<'a> {
    part: &'a str, // این struct نمی‌تواند بیشتر از منبع part زندگی کند
}

// enum هم همین‌طور:
enum Node<'a> {
    Leaf(&'a str),
    Children(&'a [Node<'a>]), // بازگشتی — lifetime یکسان
}

// می‌شود trait هم با lifetime تعریف کرد:
trait HasName<'a> {
    fn name(&self) -> &'a str;
}

struct Person<'a> {
    first: &'a str,
    last: &'a str,
}
impl<'a> HasName<'a> for Person<'a> {
    fn name(&self) -> &'a str {
        self.first // خروجی lifetime همان ورودی struct است
    }
}

impl<'a> Excerpt<'a> {
    // قانون elision ۳: خروجی &str از &self → lifetimeِ self
    fn announce(&self, msg: &str) -> &str {
        println!("نمایش بخش: {} — پیام: {}", self.part, msg);
        self.part
    }
}

fn main() {
    let novel = String::from("من می‌نویسم پس هستم. بخشی از یک رمان بلند.");

    // اولین جمله — قرض از novel
    let first = novel.split('.').next().unwrap();
    let e = Excerpt { part: first };
    println!("متن: {}", e.part);

    // struct نمی‌تواند بیشتر از novel زنده باشد — این کامپایل نمی‌شود:
    // let e;
    // {
    //     let tmp = String::from("موقتی");
    //     e = Excerpt { part: &tmp };
    // } // ⚠️ خطا: `tmp` does not live long enough
    // println!("{}", e.part);

    // enum بازگشتی با slice از نودها:
    let leaves = [Node::Leaf("الف"), Node::Leaf("ب")];
    let tree = Node::Children(&leaves);
    match tree {
        Node::Children(kids) => {
            for k in kids {
                if let Node::Leaf(t) = k {
                    println!("برگ: {}", t);
                }
            }
        }
        Node::Leaf(_) => {}
    }

    let p = Person { first: "آیدا", last: "کریمی" };
    println!("نام: {}", p.name());

    // lifetime در طول عمر — خروجی announce تا عمرِ e معتبر است
    let announced = e.announce("پیام تست");
    println!("announce برگرداند: {}", announced);
}
