// مثال ۲۰: Data Validation (#134) — Rule<T> تایپ‌دار
// اجرا: node dist/20_validation.js

interface FieldRule<T> {
  name: string;
  params?: unknown;
  test(value: T | undefined, data: Record<string, unknown>): boolean;
  message(field: string): string;
}

type Rules<T> = Partial<Record<keyof T, FieldRule<T[keyof T]>[]>>;

// ---------- Rule سازنده‌ها ----------
const required: FieldRule<unknown> = {
  name: "required",
  test: (v) => v !== undefined && v !== null && String(v).trim() !== "",
  message: (f) => `فیلد «${f}» الزامی است`,
};

const email: FieldRule<string> = {
  name: "email",
  test: (v) => v === undefined || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v),
  message: (f) => `فرمت ایمیل «${f}» نامعتبر است`,
};

const min = (n: number): FieldRule<unknown> => ({
  name: "min",
  params: n,
  test: (v) => v === undefined || String(v).length >= n,
  message: (f) => `«${f}» باید حداقل ${n} کاراکتر باشد`,
});

interface RegisterInput {
  name: string;
  email: string;
  password: string;
}

const rules: Rules<RegisterInput> = {
  name: [required, min(3)] as FieldRule<string>[],
  email: [required, email] as FieldRule<string>[],
  password: [required, min(8)] as FieldRule<string>[],
};

interface ValidationResult {
  valid: boolean;
  errors: Partial<Record<keyof RegisterInput, string[]>>;
  data: Partial<RegisterInput>;
}

function validate(input: Partial<RegisterInput>): ValidationResult {
  const errors: ValidationResult["errors"] = {};
  const data: Partial<RegisterInput> = {};
  for (const field of Object.keys(rules) as (keyof RegisterInput)[]) {
    const value = input[field];
    const fieldRules = rules[field] ?? [];
    for (const rule of fieldRules) {
      if (!rule.test(value as never, input as Record<string, unknown>)) {
        (errors[field] ??= []).push(rule.message(String(field)));
        break;
      }
    }
    if (value !== undefined && !errors[field]) data[field] = value;
  }
  return { valid: Object.keys(errors).length === 0, errors, data };
}

console.log(validate({ name: "سارا", email: "s@x.co", password: "12345678" }));
console.log(validate({ name: "ع", email: "بد", password: "123" }));
// دقت کنید: key خارج از RegisterInput در rules اصلاً قابل نوشتن نیست — تایپ اجازه نمی‌دهد!
