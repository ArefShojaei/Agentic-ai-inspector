// درس ۶: حلقه‌ها — for ،for...of ،for...in ،while ،do...while
// اجرا: node examples/06_loops.js

// ۱) حلقه کلاسیک با ایندکس:
for (let i = 0; i < 5; i++) {
  console.log("کلاسیک:", i);
}

// ۲) for...of — روی «مقدار»های آرایه:
for (const fruit of ["سیب", "موز", "گیلاس"]) {
  console.log("میوه:", fruit);
}

// ۳) for...in — روی «کلید»های شیء:
const user = { id: 1, name: "سارا", role: "admin" };
for (const key in user) {
  console.log(`کلید: ${key} — مقدار: ${user[key]}`);
}

// ۴) while با شرط:
let n = 3;
while (n > 0) {
  console.log("شمارش معکوس:", n);
  n--;
}

// ۵) do...while — حداقل یک‌بار اجرا می‌شود:
let tries = 0;
do {
  tries++;
} while (tries < 3);
console.log("تعداد تلاش:", tries);

// break و continue:
for (let i = 0; i < 10; i++) {
  if (i === 3) continue;  // رد شدن از ۳
  if (i === 6) break;      // توقف در ۶
  console.log("i =", i);
}
