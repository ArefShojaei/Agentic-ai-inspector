// درس ۱۴: import/export تایپ‌دار
// اجرا: node examples/14_modules/main.ts

import Calculator, { add, distance, type Point } from "./math.ts";

const p1: Point = { x: 0, y: 0 };
const p2: Point = { x: 3, y: 4 };

console.log("add(2,3) =", add(2, 3));
console.log("distance =", distance(p1, p2));          // 5
console.log("Calculator v" + Calculator.version);
