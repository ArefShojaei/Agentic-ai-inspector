// درس ۱: اولین برنامه — خروجی با console.log
// اجرا: node examples/01_hello.js

console.log("سلام دنیا!");                    // چاپ یک رشته
console.log("JavaScript", "روی", "Node.js");  // چند آرگومان با فاصله چاپ می‌شود
console.log(`نسخه Node: ${process.version}`);  // template literal + متغیر محیطی

// console.error برای خروجی خطا (stderr) است:
console.error("این یک پیام خطای آزمایشی است");
