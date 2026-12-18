// درس ۱۳: کلاس‌ها — constructor ،static ،#private ،get/set
// اجرا: node examples/13_classes.js

// کلاس در JS «سینتکس شیرین» روی prototype است — اما همان OOP کلاسیک را می‌سازد.

class Article {
  #views;                            // فیلد خصوصی — از بیرون قابل دسترسی نیست
  static created = 0;                // فیلد استاتیک — متعلق به خودِ کلاس

  constructor(id, title, author) {
    this.id = id;
    this.title = title;
    this.author = author;
    this.#views = 0;
    Article.created++;
  }

  read() {                           // متد عمومی
    this.#views++;
    return `«${this.title}» خوانده شد (${this.#views} بازدید)`;
  }

  get views() {                      // getter — دسترسی کنترل‌شده به فیلد خصوصی
    return this.#views;
  }

  static compare(a, b) {             // متد استاتیک — بدون نمونه صدا زده می‌شود
    return b.views - a.views;
  }
}

const a1 = new Article(1, "JS Basics", "سارا");
const a2 = new Article(2, "Go Basics", "علی");
a1.read(); a1.read(); a2.read();
console.log(a1.read());              // «JS Basics» خوانده شد (3 بازدید)
console.log("views a1:", a1.views);
// console.log(a1.#views);           // ❌ SyntaxError — خصوصی است
console.log("تعداد ساخت:", Article.created);   // 2
console.log("پربازدیدتر:", [a1, a2].sort(Article.compare)[0].title);

// instanceof:
console.log("a1 نمونه‌ای از Article؟", a1 instanceof Article);
