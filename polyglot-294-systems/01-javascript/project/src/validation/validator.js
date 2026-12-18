// ✅ Data Validation (#134) — اعتبارسنجی با ruleهای قابل‌ترکیب و پیام فارسی

export const Rule = {
  required: { name: "required", params: 0, test: (v) => v !== undefined && v !== null && String(v).trim() !== "" },
  string:  { name: "string", params: 0, test: (v) => v === undefined || typeof v === "string" },
  number:  { name: "number", params: 0, test: (v) => v === undefined || typeof v === "number" && !Number.isNaN(v) },
  boolean: { name: "boolean", params: 0, test: (v) => v === undefined || typeof v === "boolean" },
  email:   { name: "email", params: 0, test: (v) => v === undefined || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v) },
  min: (n) => ({ name: "min", params: n, test: (v) => v === undefined || String(v).length >= n }),
  max: (n) => ({ name: "max", params: n, test: (v) => v === undefined || String(v).length <= n }),
  in: (...list) => ({ name: "in", params: list.join(","), test: (v) => v === undefined || list.includes(v) }),
  confirmed: (other) => ({ name: "confirmed", params: other, test: (v, data) => v === undefined || v === data[other] }),
  slug: { name: "slug", params: 0, test: (v) => v === undefined || /^[a-z0-9]+(?:-[a-z0-9]+)*$/.test(v) },
};

const MESSAGES = {
  required:   (f) => `فیلد «${f}» الزامی است`,
  string:     (f) => `«${f}» باید رشته باشد`,
  number:     (f) => `«${f}» باید عدد باشد`,
  boolean:    (f) => `«${f}» باید true/false باشد`,
  email:      (f) => `فرمت ایمیل «${f}» نامعتبر است`,
  min:        (f, n) => `«${f}» باید حداقل ${n} کاراکتر باشد`,
  max:        (f, n) => `«${f}» حداکثر ${n} کاراکتر می‌تواند باشد`,
  "in":       (f, list) => `«${f}» باید یکی از (${list}) باشد`,
  confirmed:  (f) => `«${f}» با فیلد تکرارش یکسان نیست`,
  slug:       (f) => `«${f}» باید slug معتبر باشد (مثلاً my-post-123)`,
};

export class ValidationError extends Error {
  constructor(errors) {
    super("اعتبارسنجی داده ناموفق بود");
    this.name = "ValidationError";
    this.errors = errors;
    this.status = 422;
  }
}

export class Validator {
  #rules;
  constructor(rules) { this.#rules = rules; }

  /** validate({name: "x"}) → داده‌ی تمیز یا throw ValidationError */
  validate(data = {}) {
    const errors = {};
    const clean = {};
    for (const [field, rules] of Object.entries(this.#rules)) {
      const value = data[field];
      for (const rule of rules) {
        if (!rule.test(value, data)) {
          (errors[field] ??= []).push(MESSAGES[rule.name](field, rule.params));
          break;
        }
      }
      if (value !== undefined && !(field in errors)) clean[field] = value;
    }
    if (Object.keys(errors).length > 0) throw new ValidationError(errors);
    return clean;
  }
}
