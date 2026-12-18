// درس ۸: Type Alias در برابر Interface — و ترکیب‌های قدرتمند
// اجرا: node examples/08_type_alias.ts

// ---------- type برای unionها بهترین است ----------
type Role = "admin" | "editor" | "reader";
type Json = string | number | boolean | null | Json[] | { [k: string]: Json };

// ---------- intersection با & ----------
type WithTimestamps = { createdAt: Date; updatedAt: Date };
type Article = { id: number; title: string };
type ArticleRecord = Article & WithTimestamps;

const rec: ArticleRecord = {
  id: 1, title: "ترکیب تایپ‌ها",
  createdAt: new Date(), updatedAt: new Date(),
};
console.log("ArticleRecord:", rec.title, rec.createdAt.getFullYear());

// ---------- interface هم intersection دارد (extends) ----------
type Role2 = Role;   // alias می‌تواند union بماند؛ interface نمی‌تواند!

// ---------- تایپ شرطی (Conditional) ----------
type NonEmpty<T> = T extends (infer U)[] ? U : never;
type Item = NonEmpty<string[]>;    // string

// ---------- تایپ تابع بازگشتی برای JSON ----------
function isJson(v: unknown): v is Json {
  if (["string", "number", "boolean"].includes(typeof v) || v === null) return true;
  if (Array.isArray(v)) return v.every(isJson);
  if (typeof v === "object") return Object.values(v).every(isJson);
  return false;
}
console.log("معتبر؟", isJson({ a: [1, "x", true] }));   // true
console.log("نامعتبر؟", isJson(() => 1));                // false

// قاعده‌ی انتخاب:
//  - union/intersection/mapped/conditional → type
//  - قراردادِ کلاس‌ها و اشیا که قرار است expand شود → interface
