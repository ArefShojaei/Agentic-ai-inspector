// مثال ۲۵: Data Validation (#134) — اعتبارسنجی داده
// اجرا: node examples/25_validation.js

class Validator {
  #rules;               // { field: [ruleFns] }
  #messages = {};

  constructor(rules) { this.#rules = rules; }

  validate(data) {
    const errors = {};
    for (const [field, rules] of Object.entries(this.#rules)) {
      const value = data[field];
      for (const { name, params, test } of rules) {
        if (!test(value, data)) {
          (errors[field] ??= []).push(this.#message(name, field, params));
          break;                          // اولین خطای هر فیلد کافی است
        }
      }
    }
    return { valid: Object.keys(errors).length === 0, errors };
  }

  #message(name, field, params) {
    const map = {
      required: `فیلد «${field}» الزامی است`,
      min: `«${field}» باید حداقل ${params} کاراکتر باشد`,
      email: `فرمت ایمیل «${field}» نامعتبر است`,
      confirmed: `«${field}» با تکرارش یکی نیست`,
    };
    return map[name] ?? `«${field}» نامعتبر است`;
  }
}

// Rule helpers — همان چیزی که در کنترلرهای ثبت‌نام/مقاله استفاده می‌شود:
const Rule = {
  required: { name: "required", params: 0, test: v => v !== undefined && v !== null && String(v).trim() !== "" },
  min: (n)  => ({ name: "min", params: n, test: v => String(v ?? "").length >= n }),
  email:    { name: "email", params: 0, test: v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v ?? "") },
  confirmed: (other) => ({ name: "confirmed", params: 0, test: (v, data) => v === data[other] }),
};

const validator = new Validator({
  name:     [Rule.required, Rule.min(3)],
  email:    [Rule.required, Rule.email],
  password: [Rule.required, Rule.min(8), Rule.confirmed("password_confirm")],
});

// تست ۱ — داده‌ی درست:
const ok = validator.validate({
  name: "سارا محمدی", email: "sara@example.com",
  password: "12345678", password_confirm: "12345678",
});
console.log("نتیجه ۱:", ok.valid ? "✅ گذشت" : ok.errors);

// تست ۲ — همه خطاها:
const bad = validator.validate({ name: "ع", email: "not-an-email", password: "123", password_confirm: "456" });
console.log("نتیجه ۲:", bad.valid ? "✅" : "❌");
for (const [field, errs] of Object.entries(bad.errors)) {
  console.log(`  • ${field}: ${errs.join(" | ")}`);
}

// تست ۳ — فیلد جاافتاده:
const missing = validator.validate({ email: "a@b.co" });
console.log("نتیجه ۳:", missing.valid ? "✅" : "❌", missing.errors);
