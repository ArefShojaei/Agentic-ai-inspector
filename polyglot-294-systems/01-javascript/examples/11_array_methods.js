// درس ۱۱: map / filter / reduce / find / some / every / sort
// اجرا: node examples/11_array_methods.js

const users = [
  { id: 1, name: "علی",   role: "admin",  age: 30 },
  { id: 2, name: "سارا",  role: "editor", age: 25 },
  { id: 3, name: "رضا",   role: "reader", age: 17 },
  { id: 4, name: "مینا",  role: "editor", age: 28 },
];

// ۱) map — تبدیل هر عنصر (فقط نام‌ها را می‌خواهیم):
const names = users.map(u => u.name);
console.log("names:", names);                       // ["علی","سارا","رضا","مینا"]

// ۲) filter — نگه‌داشتن ویرایشگرها:
const editors = users.filter(u => u.role === "editor");
console.log("editors:", editors.map(u => u.name));  // ["سارا","مینا"]

// ۳) reduce — میانگین سن بزرگسالان:
const adults = users.filter(u => u.age >= 18);
const avgAge = adults.reduce((sum, u) => sum + u.age, 0) / adults.length;
console.log("میانگین سن بزرگسالان:", avgAge);         // 27.66…

// ۴) find / findIndex:
console.log("اولین admin:", users.find(u => u.role === "admin").name);
console.log("ایندکس رضا:", users.findIndex(u => u.name === "رضا"));

// ۵) some / every:
console.log("کسی زیر ۱۸ هست؟", users.some(u => u.age < 18));   // true
console.log("همه بالای ۱۵؟", users.every(u => u.age > 15));     // true

// ۶) sort — مرتب‌سازی نزولی سن (sort اصلی را تغییر می‌دهد؛ با spread کپی می‌گیریم):
const byAge = [...users].sort((a, b) => b.age - a.age);
console.log("مرتب بر اساس سن:", byAge.map(u => `${u.name}:${u.age}`));

// ۷) chaining — همین‌ها را می‌توان زنجیره کرد (کاربرد روزمره در پروژه‌ها):
const result = users
  .filter(u => u.role !== "reader")
  .map(u => `${u.name} (${u.role})`)
  .join(" | ");
console.log("نتیجه زنجیره:", result);

// این متدها در پروژه‌ی CMS همین بسته برای «فیلتر مقالات بر اساس دسته» و
// «مرتب‌سازی بر اساس تاریخ» استفاده می‌شوند (Filtering #141 و Sorting #142 فایل زمینه).
