// درس ۱۲: اشیا — متدها، destructuring، getters، Object.keys/values/entries
// اجرا: node examples/12_objects.js

// ساخت شیء با متد:
const article = {
  id: 1,
  title: "آموزش JavaScript",
  views: 120,
  tags: ["js", "web"],
  summary() {                     // متد کوتاه (shorthand)
    return `${this.title} — ${this.views} بازدید`;
  },
  get doubleViews() {             // getter — مثل یک property خوانده می‌شود
    return this.views * 2;
  },
};
console.log(article.summary());
console.log("doubleViews:", article.doubleViews);

// Object.keys / values / entries:
console.log("کلیدها:", Object.keys(article));
console.log("مقادیر عددی:", Object.values(article).filter(v => typeof v === "number"));

// Destructuring — استخراج از شیء:
const { title, views, tags: [firstTag] } = article;
console.log(title, views, firstTag);

// spread و rest در شیء:
const withAuthor = { ...article, author: "سارا", views: 999 };
const { id, ...rest } = withAuthor;       // rest = همه به‌جز id
console.log("بدون id:", Object.keys(rest).join(", "));

// JSON — تبادل داده (Serialization #136 فایل زمینه):
const json = JSON.stringify(article, null, 2);   // شیء → رشته
console.log("JSON:", json.slice(0, 50) + "…");
const parsed = JSON.parse(json);                 // رشته → شیء
console.log("بازگشتی:", parsed.title === article.title);

// ساخت کلید پویا:
const key = "dynamicField";
const obj = { [key]: "مقدار" };
console.log(obj.dynamicField);
