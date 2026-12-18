// ماژول math — توابع و مقادیر قابل صادرش
export function add(a, b) { return a + b; }
export const PI = 3.14159;

// default export — هر ماژول فقط یک default دارد:
export default function circleArea(r) {
  return PI * r ** 2;
}
