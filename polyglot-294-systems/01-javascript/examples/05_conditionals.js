// درس ۵: شرط‌ها — if / else if / else و عملگرهای منطقی
// اجرا: node examples/05_conditionals.js

const age = 20;
const hasTicket = true;

if (age >= 18 && hasTicket) {
  console.log("ورود مجاز است");
} else if (age >= 18 && !hasTicket) {
  console.log("اول بلیت بخر");
} else {
  console.log("سن کافی نیست");
}

// عملگر ternary (سه‌تایی):
const status = age >= 18 ? "بزرگسال" : "کودک";
console.log("وضعیت:", status);

// زنجیره‌ی اختیاری (optional chaining) — الگوی بسیار کاربردی:
const user = { profile: { email: "a@b.com" } };
console.log(user?.profile?.email);   // a@b.com
console.log(user?.settings?.theme); // undefined بدون خطا

// nullish coalescing — فقط null/undefined را جایگزین می‌کند:
const theme = user?.settings?.theme ?? "light";
console.log("تم:", theme);
