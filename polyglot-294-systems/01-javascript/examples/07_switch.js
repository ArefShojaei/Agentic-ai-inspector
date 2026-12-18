// درس ۷: switch — انتخاب بین حالت‌های متعدد
// اجرا: node examples/07_switch.js

// در فایل زمینه، سیستم Authorization بر اساس نقش‌ها کار می‌کند؛
// اینجا نقش کاربر را با switch بررسی می‌کنیم (همان الگوی Role System #35):

function permissionsOf(role) {
  switch (role) {
    case "admin":
      return ["article.create", "article.delete", "user.manage"];
    case "editor":
      return ["article.create"];
    case "reader":
      return ["article.read"];
    default:
      return [];              // نقش ناشناخته → بدون مجوز
  }
}

console.log("admin  →", permissionsOf("admin").join(", "));
console.log("editor →", permissionsOf("editor").join(", "));
console.log("guest  →", permissionsOf("guest").join(", ") || "بدون مجوز");

// نکته: بدون break (یا return) اجرا به case بعدی «می‌ریزد» (fall-through).
// برای بازه‌های عددی از if استفاده می‌شود؛ switch برای مقادیر دقیق (string/number) بهترین است.
