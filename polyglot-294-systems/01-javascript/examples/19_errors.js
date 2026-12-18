// درس ۱۹: مدیریت خطا — کلاس‌های خطا، throw، try/catch، الگوی Exception Handler
// اجرا: node examples/19_errors.js

// ۱) سلسله‌مراتب خطا — مثل Exception Handler (#15) فایل زمینه:
class AppError extends Error {
  constructor(message, status = 500) {
    super(message);
    this.name = this.constructor.name;
    this.status = status;
  }
}
class ValidationError extends AppError {
  constructor(field) {
    super(`مقدار «${field}» نامعتبر است`, 422);
  }
}
class NotFoundError extends AppError {
  constructor(what) {
    super(`${what} یافت نشد`, 404);
  }
}

// ۲) پرتاب و گرفتن:
function findArticle(id) {
  if (id <= 0) throw new ValidationError("id");
  if (id > 100) throw new NotFoundError("مقاله");
  return { id, title: "..." };
}

for (const id of [0, 150, 5]) {
  try {
    console.log("نتیجه:", findArticle(id).title);
  } catch (err) {
    if (err instanceof AppError) {                // خطای خودِ برنامه
      console.log(`【${err.name} / ${err.status}】 ${err.message}`);
    } else {                                      // خطای غیرمنتظره
      console.error("خطای ناشناخته:", err);
    }
  } finally {
    console.log(`  → درخواست برای id=${id} تمام شد`);
  }
}

// ۳) خطا در کد async:
async function risky() { throw new AppError("خطای async", 503); }
risky().catch(e => console.log("گرفته شد از async:", e.status, e.message));

// ۴) رویدادهای خطای اپلیکیشن (Error Reporting #227):
process.on("uncaughtException", (err) => {
  console.error("uncaught — برنامه را امن تمام کن:", err.message);
});
