// درس ۱۵: ماژول‌ها — import / export
// اجرا: node examples/15_modules/main.js

import circleArea, { add, PI } from "./math.js";   // default + named
import * as everything from "./math.js";            // همه به یک شیء

console.log("add(2,3) =", add(2, 3));
console.log("PI =", PI);
console.log("circleArea(2) =", circleArea(2).toFixed(2));
console.log("کل صادرات math:", Object.keys(everything).join(", "));
