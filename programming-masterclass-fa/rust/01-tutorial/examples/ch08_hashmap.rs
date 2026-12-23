// فصل ۸ — HashMap: ownership، entry API و struct سفارشی
// rustc -A dead_code ch08_hashmap.rs && ./ch08_hashmap

use std::collections::HashMap;

// کلید سفارشی — باید Hash + Eq (و PartialEq برای عمل) داشته باشد:
#[derive(Hash, Eq, PartialEq, Debug, Clone)]
struct UserId(u64);

#[derive(Debug)]
struct Profile {
    name: String,
    level: u8,
}

fn main() {
    // ساختن:
    let mut scores: HashMap<String, i32> = HashMap::new();
    scores.insert(String::from("امیر"), 95);

    // insert مالکیت key و value را می‌گیرد:
    let name = String::from("سارا");
    scores.insert(name, 88);
    // println!("{}", name); // ⚠️ خطا: name به داخل HashMap منتقل شد

    // get — خواندن قرضی:
    let amir = scores.get("امیر");
    println!("امیر: {:?}", amir); // Some(95)

    // insert دوباره مقدار قبلی را برمی‌گرداند:
    let old = scores.insert(String::from("امیر"), 100);
    println!("مقدار قبلی امیر = {:?}، جدید = {}", old, scores["امیر"]);

    // get_mut — تغییر درجا:
    if let Some(score) = scores.get_mut("سارا") {
        *score += 12;
    }
    println!("سارا بعد از افزودن: {}", scores["سارا"]);

    // entry API — الگوی «اگر نبود بساز» فقط با یک lookup:
    let text = "سلام سلام دنیا سلام راست دنیا راست راست";
    let mut freq: HashMap<&str, u32> = HashMap::new();
    for word in text.split_whitespace() {
        // or_insert مقدار فعلی (یا مقدار پیش‌فرض) را به‌صورت mutable برمی‌گرداند
        *freq.entry(word).or_insert(0) += 1;
    }
    println!("فراوانی کلمات: {:?}", freq);

    // بگرد در entry با کامبینیشن‌ها:
    let mut counters: HashMap<char, i32> = HashMap::new();
    for ch in "mississippi".chars() {
        *counters.entry(ch).or_insert(0) += 1;
    }
    let mut items: Vec<(char, i32)> = counters.into_iter().collect();
    items.sort_by_key(|(_, c)| -c);
    println!("حروف mississippi مرتب: {:?}", items);

    // کلید struct سفارشی:
    let mut users: HashMap<UserId, Profile> = HashMap::new();
    users.insert(UserId(1), Profile { name: "مدیر".into(), level: 10 });
    users.insert(UserId(2), Profile { name: "مهمان".into(), level: 1 });
    println!("کاربر ۱ = {:?}", users.get(&UserId(1)));

    // پیمایش — ترتیب تضمینی ندارد!
    for (uid, p) in &users {
        println!("{} → {} (سطح {})", uid.0, p.name, p.level);
    }

    // remove:
    let removed = users.remove(&UserId(2));
    println!("حذف‌شده: {:?}", removed);

    // از Vec به HashMap با collect:
    let teams = vec![("آبی", 12), ("قرمز", 8)];
    let team_map: HashMap<&str, i32> = teams.into_iter().collect();
    println!("{:?}", team_map);

    // contains_key:
    println!("داریم «امیر»؟ {}", scores.contains_key("امیر"));
}
