// فصل ۸ — پروژهٔ کوچک: شمارش کلمات (wordcount) با HashMap و iterator
// rustc -A dead_code ch08_wordcount.rs && ./ch08_wordcount

use std::collections::HashMap;

// تحلیل متن فارسی/انگلیسی — نرمال‌سازی ساده + شمارش
fn word_count(text: &str) -> HashMap<String, usize> {
    text.split_whitespace() // تقسیم بر فاصله‌ها
        .map(|w| w.trim_matches(|c: char| !c.is_alphanumeric()).to_lowercase())
        .filter(|w| !w.is_empty())
        .fold(HashMap::new(), |mut acc, w| {
            *acc.entry(w).or_insert(0) += 1;
            acc
        })
}

// ۵ کلمهٔ پرتکرار:
fn top_words(freq: &HashMap<String, usize>, n: usize) -> Vec<(String, usize)> {
    let mut v: Vec<(String, usize)> = freq
        .iter()
        .map(|(k, c)| (k.clone(), *c))
        .collect();
    v.sort_by(|a, b| b.1.cmp(&a.1).then(a.0.cmp(&b.0))); // نزولی تعداد، سپس صعودی الفبا
    v.truncate(n);
    v
}

fn main() {
    let text = "راست زبان راست راست ایمنی راست سرعت راست memory memory بدون GC";
    let freq = word_count(text);
    println!("کل کلمات منحصربه‌فرد: {}", freq.len());

    for (w, c) in top_words(&freq, 5) {
        println!("{:>10} → {}", w, c);
    }

    // سنجه‌های متن:
    let chars: usize = text.chars().count();
    let bytes = text.len();
    println!("کاراکترها: {}، بایت‌ها: {} (UTF-8)", chars, bytes);

    // ترکیب چند HashMap:
    let extra = word_count("rust rust مکمل");
    let merged: HashMap<String, usize> = freq
        .into_iter()
        .chain(extra.into_iter())
        .fold(HashMap::new(), |mut acc, (k, c)| {
            *acc.entry(k).or_insert(0) += c;
            acc
        });
    println!("بعد از merge: {} واژه", merged.len());
    println!("rust = {:?}", merged.get("rust"));
    println!("راست = {:?}", merged.get("راست"));
}
