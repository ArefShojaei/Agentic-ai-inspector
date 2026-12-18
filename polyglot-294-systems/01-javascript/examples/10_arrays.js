// درس ۱۰: آرایه‌ها — متدهای اصلی
// اجرا: node examples/10_arrays.js

const nums = [5, 3, 8, 1, 9, 2];

// اندازه و دسترسی:
console.log("طول:", nums.length);
console.log("اولین:", nums[0], "آخرین:", nums.at(-1));

// افزودن/حذف:
const arr = [1, 2, 3];
arr.push(4);          // ته آرایه
arr.unshift(0);       // سر آرایه
arr.pop();            // حذف از ته
arr.shift();          // حذف از سر
console.log("بعد از تغییرات:", arr);

// جستجو:
console.log("ایندکس 8:", nums.indexOf(8));
console.log("شامل 9؟", nums.includes(9));

// برش و اتصال:
console.log("slice(1,3):", nums.slice(1, 3));     // برش بدون تغییر اصلی
const merged = [...nums, 100, 200];
console.log("merged:", merged);

// آرایه‌ی تو در تو (مثل ساختار Category → Articles در CMS):
const categories = [
  { name: "frontend", articles: [{ title: "A" }] },
  { name: "backend", articles: [{ title: "B" }, { title: "C" }] },
];
console.log("تعداد کل مقالات:",
  categories.reduce((sum, c) => sum + c.articles.length, 0));  // 3
