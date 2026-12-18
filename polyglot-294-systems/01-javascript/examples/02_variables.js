// درس ۲: متغیرها — let ،const ،var و انواع داده
// اجرا: node examples/02_variables.js

let counter = 10;        // let: قابل تغییر
counter = counter + 5;
console.log("counter =", counter);   // 15

const PI = 3.14;         // const: غیرقابل تغییر
// PI = 2;              // ❌ TypeError: Assignment to constant variable

let price = 19.99;       // عدد اعشاری (Number)
let isActive = true;     // بولین
let nothing = null;      // عمداً خالی
let notSet;              // undefined — تعریف شده ولی مقدار ندارد
let bigNumber = 9007199254740993n;  // BigInt برای اعداد خیلی بزرگ
let unique = Symbol("id"); // Symbol — شناسه یکتا (کلید شیء)

console.log(typeof price, typeof isActive, typeof nothing, typeof notSet, typeof bigNumber, typeof unique);
// number boolean object undefined bigint symbol
// نکته: typeof null برابر "object" است — یک باگ تاریخی زبان!
console.log("typeof null =", typeof nothing);
