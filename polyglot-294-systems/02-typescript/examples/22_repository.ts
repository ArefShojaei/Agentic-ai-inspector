// مثال ۲۲: Repository System (#128) — generic + Soft Delete + Pagination
// اجرا: node dist/22_repository.js

interface Identifiable { id: number }
interface QueryOptions<T> {
  page?: number;
  perPage?: number;
  filter?: Partial<Record<keyof T, unknown>>;
  sort?: { by: keyof T; dir: "asc" | "desc" };
}
interface Paginated<T> { data: T[]; meta: { total: number; page: number; perPage: number } }

interface Repository<T extends Identifiable> {
  create(data: Omit<T, "id">): T;
  find(id: number): T | null;
  all(options?: QueryOptions<T>): Paginated<T>;
  update(id: number, changes: Partial<T>): T | null;
  delete(id: number): boolean;
  restore(id: number): boolean;
}

class InMemoryRepository<T extends Identifiable> implements Repository<T> {
  private store = new Map<number, T>();
  private trashed = new Set<number>();
  private nextId = 1;

  create(data: Omit<T, "id">): T {
    const item = { ...data, id: this.nextId++ } as T;
    this.store.set(item.id, item);
    return structuredClone(item);
  }

  find(id: number): T | null {
    const item = this.store.get(id);
    return item && !this.trashed.has(id) ? structuredClone(item) : null;
  }

  all({ page = 1, perPage = 10, filter, sort }: QueryOptions<T> = {}): Paginated<T> {
    let items = [...this.store.entries()]
      .filter(([id]) => !this.trashed.has(id))
      .map(([, it]) => structuredClone(it));
    if (filter) {
      items = items.filter(it =>
        (Object.keys(filter) as (keyof T)[]).every(k => it[k] === filter[k]));
    }
    if (sort) {
      const dir = sort.dir === "desc" ? -1 : 1;
      items.sort((a, b) => (a[sort.by] > b[sort.by] ? dir : -dir));
    }
    const total = items.length;
    const start = (page - 1) * perPage;
    return { data: items.slice(start, start + perPage), meta: { total, page, perPage } };
  }

  update(id: number, changes: Partial<T>): T | null {
    const item = this.store.get(id);
    if (!item || this.trashed.has(id)) return null;
    Object.assign(item, changes);
    return structuredClone(item);
  }

  delete(id: number): boolean {         // Soft Delete (#147)
    if (!this.store.has(id)) return false;
    return this.trashed.add(id), true;
  }

  restore(id: number): boolean { return this.trashed.delete(id); }
}

// ---------- استفاده ----------
interface Article extends Identifiable {
  title: string;
  category: "frontend" | "backend";
  views: number;
}

const articles = new InMemoryRepository<Article>();
articles.create({ title: "TS Basics", category: "frontend", views: 100 });
articles.create({ title: "Go Basics", category: "backend", views: 300 });
articles.create({ title: "Django", category: "backend", views: 200 });

const backend = articles.all({ filter: { category: "backend" }, sort: { by: "views", dir: "desc" } });
console.log("بک‌اند بر اساس بازدید:", backend.data.map(a => `${a.title}(${a.views})`));

articles.delete(1);
console.log("بعد از حذف منطقی، پیدا می‌شود؟", articles.find(1) !== null);   // false
articles.restore(1);
console.log("بعد از restore؟", articles.find(1) !== null);                  // true

// articles.all({ filter: { category: "oops" } });  ← تایپ اجازه‌ی کلید ناشناخته نمی‌دهد!
// sort: { by: "views", dir: "up" }                ← dir فقط asc/desc است!
