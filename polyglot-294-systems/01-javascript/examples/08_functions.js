// درس ۸: توابع — تعریف، آرگومان، Arrow Function، rest/spread
// اجرا: node examples/08_functions.js

// ۱) تعریف کلاسیک (function declaration):
function add(a, b) {
  return a + b;
}

// ۲) Function Expression:
const multiply = function (a, b) { return a * b; };

// ۳) Arrow Function (ES6) — کوتاه‌ترین شکل:
const square = (x) => x * x;

// ۴) آرگومان پیش‌فرض:
function greet(name = "مهمان", greeting = "سلام") {
  return `${greeting}، ${name}!`;
}

// ۵) rest parameters — تعداد نامشخص آرگومان:
function sum(...nums) {
  return nums.reduce((total, n) => total + n, 0);
}

// ۶) توابع می‌توانند «مقدار» باشند (first-class functions):
function apply(fn, value) {   // تابع را به عنوان آرگومان می‌گیرد
  return fn(value);
}

console.log(add(2, 3));           // 5
console.log(multiply(4, 5));      // 20
console.log(square(6));           // 36
console.log(greet());             // سلام، مهمان!
console.log(greet("مینا", "درود")); // درود، مینا!
console.log(sum(1, 2, 3, 4));     // 10
console.log(apply(square, 9));    // 81

// spread — باز کردن آرایه/شیء:
const arr = [1, 2, 3];
console.log([...arr, 4]);                 // [1,2,3,4]
const user = { name: "علی", age: 30 };
const userCopy = { ...user, city: "شیراز" };  // کپی + افزودن
console.log(userCopy);
