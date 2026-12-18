// درس ۶: توابع — تایپ پارامتر/خروجی، overload، اینترفیس تابع
// اجرا: node examples/06_functions.ts

// ---------- تایپ صریح ----------
function add(a: number, b: number): number {
  return a + b;
}

// ---------- optional و default ----------
function paginate(page = 1, perPage = 10): { offset: number; limit: number } {
  return { offset: (page - 1) * perPage, limit: perPage };
}
console.log(paginate(), paginate(3), paginate(2, 5));

// ---------- rest parameters ----------
function sum(...nums: number[]): number {
  return nums.reduce((a, b) => a + b, 0);
}
console.log("مجموع:", sum(1, 2, 3, 4));

// ---------- تایپ تابع (callable interface) ----------
interface Handler {
  (ctx: { path: string }): string;
}
const h: Handler = (ctx) => `مسیر: ${ctx.path}`;
console.log(h({ path: "/users" }));

// ---------- Overloads — چند امضا برای یک تابع ----------
function find(key: number): string;
function find(key: string): string;
function find(key: number | string): string {
  return typeof key === "number" ? `id=${key}` : `slug=${key}`;
}
console.log(find(7), "|", find("my-post"));

// ---------- void و never ----------
function log(msg: string): void {          // void = چیزی برنمی‌گرداند
  console.log("  [log]", msg);
}
function fail(message: string): never {     // never = همیشه throw می‌کند
  throw new Error(message);
}
log("hello");
try { fail("تست never"); } catch (e) { console.log("گرفته شد:", (e as Error).message); }
