// فصل ۷ — traitها: تعریف، default method، پیاده‌سازی و trait bound
// rustc -A dead_code ch07_traits.rs && ./ch07_traits

trait Summary {
    fn author(&self) -> String;

    // متد پیش‌فرض — می‌شود override کرد
    fn summarize(&self) -> String {
        format!("(نوشتهٔ {})", self.author())
    }
}

#[derive(Clone)]
struct Article {
    title: String,
    author: String,
}

#[derive(Clone)]
struct Tweet {
    username: String,
    content: String,
}

impl Summary for Article {
    fn author(&self) -> String {
        self.author.clone()
    }
    // summarize از default استفاده می‌کند
}

impl Summary for Tweet {
    fn author(&self) -> String {
        format!("@{}", self.username)
    }
    // override با پیاده‌سازی خودمان:
    fn summarize(&self) -> String {
        format!("{}: {}", self.author(), self.content)
    }
}

// trait bound در تابع — سه شکل:
fn notify_impl_trait(item: &impl Summary) {
    // شکل ۱: impl Trait — خوانا
    println!("اعلان: {}", item.summarize());
}

fn notify_generic<T: Summary>(item: &T) {
    // شکل ۲: generic کامل
    println!("generic: {}", item.summarize());
}

fn compare<T>(a: &T, b: &T)
where
    // شکل ۳: where — برای boundهای طولانی
    T: Summary + Clone,
{
    // «هر دو از همان نوع» — با impl Trait این تضمین نمی‌شد
    println!("{} در برابر {}", a.summarize(), b.summarize());
}

fn largest<T: PartialOrd + Copy>(list: &[T]) -> T {
    let mut max = list[0];
    for &item in list {
        if item > max {
            max = item;
        }
    }
    max
}

fn main() {
    let a = Article {
        title: String::from("چرا Rust محبوب شد"),
        author: String::from("مریم احمدی"),
    };
    let t = Tweet {
        username: String::from("rustlang"),
        content: String::from("نسخهٔ جدید منتشر شد! 🦀"),
    };

    println!("مقاله: {}", a.summarize()); // default method
    println!("توییت: {}", t.summarize()); // overridden

    notify_impl_trait(&a);
    notify_impl_trait(&t);
    notify_generic(&a);

    // دو مقاله — همان نوع → compare اوکی:
    let a2 = Article {
        title: String::from("مقالهٔ دوم"),
        author: String::from("کاربر دیگر"),
    };
    compare(&a, &a2);

    // largest با انواع مختلف:
    println!("بزرگ‌ترین عدد = {}", largest(&[3, 7, 2, 9, 4]));
    println!("بزرگ‌ترین رشته = {}", largest(&["سلام", "دنیا", "راست"]));

    // trait bound شرطی (conditionally implement) — برای انواع Clone+Default:
    use std::fmt::Debug;
    fn debug_default<T: Debug + Default>(_: T) -> &'static str {
        "این نوع Debug و Default دارد"
    }
    println!("{}", debug_default(0i32));

    // impl Trait در نوع برگشتی — type نامرئی اما مشخص:
    fn make_summary() -> impl Summary {
        Article {
            title: "x".into(),
            author: "سیستم".into(),
        }
    }
    println!("{}", make_summary().summarize());
}
