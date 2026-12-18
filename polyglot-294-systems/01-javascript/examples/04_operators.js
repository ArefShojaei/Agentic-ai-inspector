// درس ۴: عملگرها — حسابی، مقایسه، منطقی، و عملگرهای مدرن JS
// اجرا: node examples/04_operators.js

// ---------- ۱) عملگرهای حسابی ----------
console.log("7 + 3 =", 7 + 3);     // 10
console.log("7 - 3 =", 7 - 3);     // 4
console.log("7 * 3 =", 7 * 3);     // 21
console.log("7 / 2 =", 7 / 2);     // 3.5  ← تقسیم JS اعشاری است (برخلاف تقسیم صحیح C/Java)
console.log("7 % 2 =", 7 % 2);     // 1    ← باقیمانده
console.log("2 ** 10 =", 2 ** 10); // 1024 ← توان

let x = 10;
x += 5;   console.log("x += 5  →", x);   // 15
x -= 3;   console.log("x -= 3  →", x);   // 12
x *= 2;   console.log("x *= 2  →", x);   // 24
x++;      console.log("x++     →", x);   // 25
x--;      console.log("x--     →", x);   // 24

// ---------- ۲) عملگرهای مقایسه ----------
console.log("5 == '5'  →", 5 == "5");    // true  ← تساویِ با تبدیل نوع (خطرناک!)
console.log("5 === '5' →", 5 === "5");   // false ← تساوی سخت‌گیرانه (پیش‌فرض شما)
console.log("5 !== '5' →", 5 !== "5");  // true
console.log("3 < 2     →", 3 < 2);     // false
console.log("null == undefined  →", null == undefined);   // true (استثنای معروف)
console.log("null === undefined →", null === undefined);  // false

// قاعده‌ی طلایی: همیشه === و !== استفاده کنید (در TypeScript این مشکل کلاً حذف می‌شود).

// ---------- ۳) عملگرهای منطقی ----------
const isAdmin = true, isActive = false;
console.log("isAdmin && isActive →", isAdmin && isActive);  // false
console.log("isAdmin || isActive →", isAdmin || isActive);  // true
console.log("!isAdmin →", !isAdmin);                          // false

// short-circuit — ارزیابی تا جایی که لازم است ادامه پیدا می‌کند:
const user = null;
console.log("user?.name →", user?.name);          // undefined (بدون خطا)
console.log("user?.name ?? 'مهمان' →", user?.name ?? "مهمان");

// && و || مقدارِ عملوند را برمی‌گردانند نه لزوماً true/false:
console.log("'a' || 'b' →", "a" || "b");   // "a"
console.log("'' || 'b' →", "" || "b");    // "b"
console.log("0 && 100  →", 0 && 100);     // 0

// ---------- ۴) عملگرهای بیتی (برای масک مجوزها کاربرد دارد!) ----------
const READ = 1;      // 0001
const WRITE = 2;     // 0010
const DELETE = 4;    // 0100

let perms = READ | WRITE;              // 0011 → 3 — «یا» بیتی
console.log("READ|WRITE =", perms);
console.log("دارد WRITE؟", (perms & WRITE) !== 0);     // true — «و» بیتی
console.log("دارد DELETE؟", (perms & DELETE) !== 0);   // false
perms &= ~WRITE;                        // حذف WRITE
console.log("بعد از حذف WRITE →", perms === READ);

// همین تکنیک در سیستم Permission فایل زمینه (#36) برای ذخیره‌ی فشرده‌ی مجوزها استفاده می‌شود.
