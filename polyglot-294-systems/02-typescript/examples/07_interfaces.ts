// درس ۷: Interface — قرارداد سیستم‌ها (مهم‌ترین درس TS!)
// اجرا: node examples/07_interfaces.ts

// بخش ۴ فایل زمینه: برای هر سیستم باید «Interfaces» تعریف کنیم —
// TS دقیقاً همین را با interface رسمی می‌دهد.

// ---------- قرارداد Repository (#128) ----------
interface Repository<T> {
  create(data: Omit<T, "id">): T;
  find(id: number): T | null;
  all(): T[];
  update(id: number, changes: Partial<T>): T | null;
  delete(id: number): boolean;
}

// ---------- پیاده‌سازی درون‌حافظه‌ای ----------
interface Article { id: number; title: string; status: "draft" | "published" }

class InMemoryRepo implements Repository<Article> {
  private items = new Map<number, Article>();
  private nextId = 1;

  create(data: Omit<Article, "id">): Article {
    const item = { id: this.nextId++, ...data };
    this.items.set(item.id, item);
    return item;
  }
  find(id: number) { return this.items.get(id) ?? null; }
  all() { return [...this.items.values()]; }
  update(id: number, changes: Partial<Article>) {
    const item = this.items.get(id);
    if (!item) return null;
    Object.assign(item, changes);
    return item;
  }
  delete(id: number) { return this.items.delete(id); }
}

const repo = new InMemoryRepo();
const a = repo.create({ title: "TS Interface", status: "draft" });
console.log("ساخته شد:", a);
console.log("update:", repo.update(a.id, { status: "published" }));

// ---------- extends — قرارداد روی قرارداد ----------
interface SoftDeletable { softDelete(id: number): boolean; }   // نام متفاوت تا تعارض پیش نیاید
interface RepositoryX<T> extends Repository<T>, SoftDeletable {}

// ---------- readonly و اختیاری ----------
interface User {
  readonly id: number;       // بعد از ساخت تغییرنکردنی (تایپ‌سطح)
  name: string;
  email?: string;            // اختیاری
}

// ---------- index signature — برای config داینامیک ----------
interface EnvBag {
  [key: string]: string | undefined;
}
const env: EnvBag = { APP_ENV: "development", APP_SECRET: "x" };
console.log("APP_ENV:", env["APP_ENV"] ?? "unset");

// اگر متدی در Repository جا بماند، TS موقع implements خطا می‌دهد —
// قرارداد نیم‌کاره از اول کامپایل گیر می‌افتد، نه وسط production.
