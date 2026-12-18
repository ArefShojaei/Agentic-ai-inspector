// درس ۱۰: abstract و generic کلاس‌ها — پایه‌ی BaseRepository
// اجرا: node examples/10_abstract.ts

interface Identifiable { id: number }

// کلاس پایه abstract — قرارداد + بخشی از پیاده‌سازی مشترک:
abstract class BaseRepository<T extends Identifiable> {
  protected store = new Map<number, T>();
  protected nextId = 1;

  abstract nextIdFor(): void;         // هر زیرکلاس می‌تواند استراتژی id خودش را بگذارد
  abstract toCreate(data: Partial<T>): T;

  create(data: Partial<T>): T {
    const item = this.toCreate({ ...data, id: this.nextId++ });
    this.store.set(item.id, item);
    return item;
  }

  find(id: number): T | null { return this.store.get(id) ?? null; }
  all(): T[] { return [...this.store.values()]; }
  count(): number { return this.store.size; }
}

interface User extends Identifiable { name: string; email: string }

class UserRepo extends BaseRepository<User> {
  nextIdFor(): void { /* اینجا strategy خاص می‌گذاریم */ }
  toCreate(data: Partial<User>): User {
    if (!data.name || !data.email) throw new Error("name و email الزامی‌اند");
    return { id: data.id ?? 0, name: data.name, email: data.email };
  }
}

const users = new UserRepo();
const u = users.create({ name: "سارا", email: "s@x.co" });
console.log("ساخته شد:", u);
console.log("همه:", users.all().length, "— count:", users.count());

// T extends Identifiable = constraint؛ اگر User شامل id:number نبود،
// extends BaseRepository از اول کامپایل نمی‌شد — قرارداد در سطح تایپ.
