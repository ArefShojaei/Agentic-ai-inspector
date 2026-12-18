// ✅ Validation تایپ‌دار (#134)
import { ValidationError } from "./types.js";

export interface RuleDef {
  name: string;
  params?: number | string;
  test(value: unknown, data: Record<string, unknown>): boolean;
  message(field: string): string;
}

export const Rule = {
  required: {
    name: "required",
    test: (v: unknown, _d: Record<string, unknown>) => v !== undefined && v !== null && String(v).trim() !== "",
    message: (f: string) => `فیلد «${f}» الزامی است`,
  },
  email: {
    name: "email",
    test: (v: unknown, _d: Record<string, unknown>) => v === undefined || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(v)),
    message: (f: string) => `فرمت ایمیل «${f}» نامعتبر است`,
  },
  min(n: number): RuleDef {
    return {
      name: "min", params: n,
      test: (v: unknown, _d: Record<string, unknown>) => v === undefined || String(v).length >= n,
      message: (f) => `«${f}» باید حداقل ${n} کاراکتر باشد`,
    };
  },
  number: {
    name: "number",
    test: (v: unknown, _d: Record<string, unknown>) => v === undefined || (typeof v === "number" && !Number.isNaN(v)),
    message: (f: string) => `«${f}» باید عدد باشد`,
  },
  confirmed(other: string): RuleDef {
    return {
      name: "confirmed", params: other,
      test: (v: unknown, data: Record<string, unknown>) => v === undefined || v === data[other],
      message: (f) => `«${f}» با فیلد تکرارش یکسان نیست`,
    };
  },
};

export type RuleMap = Record<string, RuleDef[]>;

export class Validator {
  constructor(private rules: RuleMap) {}

  /** داده‌ی تمیز برمی‌گرداند یا ValidationError با errors فارسی می‌اندازد */
  validate(data: Record<string, unknown>): Record<string, unknown> {
    const errors: Record<string, string[]> = {};
    const clean: Record<string, unknown> = {};
    for (const [field, rules] of Object.entries(this.rules)) {
      const value = data[field];
      for (const rule of rules) {
        if (!rule.test(value, data)) {
          (errors[field] ??= []).push(rule.message(field));
          break;
        }
      }
      if (value !== undefined && !errors[field]) clean[field] = value;
    }
    if (Object.keys(errors).length > 0) throw new ValidationError(errors);
    return clean;
  }
}
