// درس ۹: Closure — تابعی که محیط تعریف خود را به یاد دارد
// اجرا: node examples/09_closures.js

// Closure یعنی تابع داخلی حتی بعد از پایان تابع بیرونی،
// به متغیرهای تابع بیرونی دسترسی دارد.

function createCounter() {
  let count = 0;                    // در scope تابع بیرونی است
  return function () {              // این تابع «دستگیره» count را نگه می‌دارد
    count++;
    return count;
  };
}

const next = createCounter();
console.log(next());  // 1
console.log(next());  // 2
console.log(next());  // 3  ← count بین فراخوانی‌ها حفظ شده است!

const next2 = createCounter();      // هر بار = یک «حافظه»ی جدید
console.log("next2:", next2());     // 1

// کاربرد ۱: تابع کارخانه (function factory) — دقیقاً الگوی Middleware Builder:
function rateLimiter(max) {
  let hits = 0;
  return (shouldBlock) => {
    hits++;
    if (shouldBlock && hits > max) return "BLOCKED";
    return "OK";
  };
}
const limiter = rateLimiter(2);
console.log(limiter(true), limiter(true), limiter(true)); // OK OK BLOCKED

// کاربرد ۲: داده‌ی خصوصی (فقط از طریق توابع قابل دسترسی):
function createWallet(initial) {
  let balance = initial;               // از بیرون قابل دسترسی نیست
  return {
    deposit(amount) { balance += amount; return balance; },
    get balance() { return balance; },
  };
}
const w = createWallet(100);
console.log(w.deposit(50));  // 150
console.log(w.balance);      // 150
// console.log(w.balance = 1000); ← setter نداریم پس تغییر مستقیمِ مقدار ممکن نیست
