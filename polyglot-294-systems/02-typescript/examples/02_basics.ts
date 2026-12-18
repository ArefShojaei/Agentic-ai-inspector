// درس ۲: تایپ‌های پایه — primitive، array، tuple، enum و inference
// اجرا: node examples/02_basics.ts

// ---------- primitives ----------
let id: number = 42;
let title: string = "آموزش TS";
let isActive: boolean = true;
let nothing: null = null;
let absent: undefined = undefined;

// ---------- arrays ----------
const tags: string[] = ["ts", "web", "backend"];
const scores: Array<number> = [10, 20, 30];     // همان string[] با سینتکس generic

// ---------- tuple — طول و نوع هر خانه مشخص ----------
const httpOk: [number, string] = [200, "OK"];
const pair: [string, number] = ["عدد", 42];

// ---------- enum — مجموعه‌ی ثابت‌ها ----------
enum HttpMethod {
  GET = "GET",
  POST = "POST",
  PUT = "PUT",
  DELETE = "DELETE",
}
const m: HttpMethod = HttpMethod.POST;

// ---------- const enum — بدون خروجی JS (inline) ----------
const enum Color { Red, Green, Blue }
const c: Color = Color.Green;                    // کامپایل می‌شود به 1

// ---------- inference —annotation همیشه لازم نیست ----------
let inferred = 10;            // number
const arr = [1, 2, 3];        // number[]
const mixed = [1, "a", true]; // (string | number | boolean)[]

// ---------- type annotation برای متغیرهای let لازم‌تر است ----------
let x: number | string = 42;
x = "چهل و دو";              // ✅ چون union تعریف کردیم

console.log(id, title, isActive, tags.length, scores[0]);
console.log(httpOk, pair, m, c, inferred, arr, mixed.length, x);
