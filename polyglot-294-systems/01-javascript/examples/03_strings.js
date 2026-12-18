// درس ۳: رشته‌ها و Template Literal
// اجرا: node examples/03_strings.js

const name = "علی";
const city = 'تهران';            // تک‌کوتیشن و جفت‌کوتیشن فرقی ندارند
const multi = `خط اول
خط دوم`;                        // template literal چندخطی

console.log(`نام: ${name} — شهر: ${city}`);   // درج متغیر با ${}
console.log("طول رشته:", name.length);
console.log("بزرگ/بزرگ‌نویسی:", "abc".toUpperCase());

// روش‌های پرکاربرد:
console.log("  trim me  ".trim());                       // حذف فاصله‌ها
console.log("a,b,c".split(","));                          // ["a","b","c"]
console.log(["x","y","z"].join(" - "));                   // "x - y - z"
console.log("Hello".includes("ell"));                     // true
console.log("Hello".slice(1, 3));                         // "el"
console.log("5".padStart(3, "0"));                        // "005"
console.log(multi);

// تبدیل نوع (type conversion):
console.log("42" + 1);      // "421" — رشته + عدد = رشته! مواظب باشید
console.log(Number("42") + 1);   // 43 — تبدیل صریح
console.log(parseInt("42px", 10)); // 42
