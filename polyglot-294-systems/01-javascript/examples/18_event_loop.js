// درس ۱۸: Event Loop — JS چطور غیرهمگام کار می‌کند؟
// اجرا: node examples/18_event_loop.js

console.log("۱: sync start");

setTimeout(() => console.log("۵: macrotask (setTimeout)"), 0);

Promise.resolve().then(() => console.log("۳: microtask (promise)"));

process.nextTick(() => console.log("۲: nextTick (بالاترین اولویت)"));

setTimeout(() => console.log("۶: macrotask دوم"), 0);
Promise.resolve().then(() => console.log("۴: microtask دوم"));

console.log("۱٫۵: sync end");

// ترتیب چاپ:
// ۱ → ۱٫۵ → ۲ → ۳ → ۴ → ۵ → ۶
//
// قاعده:
//   ۱) کد sync تا آخر اجرا می‌شود.
//   ۲) microtaskها (promise/nextTick) همه تا آخرِ صف اجرا می‌شوند.
//   ۳) یک macrotask (timer/io) اجرا می‌شود، دوباره microtaskها، و به همین شکل.
//
// به همین دلیل است که:
//  - یک حلقه‌ی sync سنگین، کل سرور را قفل می‌کند (Event Loop blocked).
//  - Worker در Queue System فایل زمینه با setTimeout/interval ساخته می‌شود.
