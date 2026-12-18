// درس ۱۵: خطاها و type guards — Exception Handler تایپ‌دار (#15)
// اجرا: node examples/15_type_guards.ts

// ---------- سلسله‌مراتب خطا ----------
class AppError extends Error {
  constructor(message: string, public status: number = 500) {
    super(message);
    this.name = this.constructor.name;
  }
}
class ValidationError extends AppError {
  constructor(public errors: Record<string, string[]>) {
    super("اعتبارسنجی ناموفق", 422);
  }
}

// ---------- type guard ----------
function isAppError(e: unknown): e is AppError {
  return e instanceof AppError;
}

// ---------- تبدیل به پاسخ HTTP ----------
function toResponse(e: unknown): { status: number; body: string } {
  if (isAppError(e)) {
    if (e instanceof ValidationError) {
      return { status: 422, body: JSON.stringify({ errors: e.errors }) };
    }
    return { status: e.status, body: JSON.stringify({ error: e.message }) };
  }
  return { status: 500, body: JSON.stringify({ error: "خطای ناشناخته" }) };
}

// ---------- تست ----------
function risky(choice: number): string {
  if (choice === 1) throw new ValidationError({ email: ["فرمت نامعتبر"] });
  if (choice === 2) throw new AppError("سرویس در دسترس نیست", 503);
  return "OK";
}

for (const choice of [0, 1, 2]) {
  try {
    console.log(`choice=${choice}:`, risky(choice));
  } catch (e) {
    console.log(`choice=${choice}:`, toResponse(e));
  }
}

// الگو: هر پرتاب «یک تایپ مشخص» دارد؛ هندلر با type guard branch می‌زند؛
// پاسخ خروجی همیشه تایپ‌دار است — هیچ any در مسیر خطا وجود ندارد.
