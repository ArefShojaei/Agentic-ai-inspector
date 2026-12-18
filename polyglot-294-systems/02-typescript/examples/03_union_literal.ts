// درس ۳: Union و Literal Types — تایپِ «یکی از این‌ها»
// اجرا: node examples/03_union_literal.ts

// ---------- literal union — دقیقاً سیستم Routing فایل زمینه ----------
type HttpMethod = "GET" | "POST" | "PUT" | "PATCH" | "DELETE";

function route(method: HttpMethod, path: string): string {
  return `${method} ${path} ثبت شد`;
}

console.log(route("GET", "/users"));        // ✅
console.log(route("DELETE", "/users/1"));   // ✅
// route("FETCH", "/x");   // ❌ TS2345: "FETCH" عضو union نیست — خطا قبل از اجرا!

// ---------- union از نوع‌های مختلف ----------
type IdInput = number | string;

function findUser(id: IdInput): string {
  if (typeof id === "number") {
    return `جستجو با شناسه‌ی عددی ${id}`;
  }
  return `جستجو با ایمیل «${id}»`;          // اینجا تایپ id فقط string است (narrowing)
}
console.log(findUser(7), "|", findUser("a@b.co"));

// ---------- literal برای وضعیت‌ها (Draft/Publish فایل زمینه) ----------
type ArticleStatus = "draft" | "published" | "archived";

function canRead(status: ArticleStatus): boolean {
  return status === "published";
}
console.log("draft قابل خواندن؟", canRead("draft"));       // false
console.log("published قابل خواندن؟", canRead("published")); // true

// نکته: هر string جداگانه‌ای که به تابع بدهید و عضو union نباشد،
// موقع کامپایل گیر می‌کند — این یعنی «مستندسازی + امنیت» با هم.
