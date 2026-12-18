// 🗃️ Repository درون‌حافظه‌ای تایپ‌دار (#128) + Soft Delete (#147) + Pagination (#138)
import type { IRepository, QueryOptions, Paginated, Identifiable } from "./types.js";

export class InMemoryRepository<T extends Identifiable> implements IRepository<T> {
  private store = new Map<number, T>();
  private trashed = new Set<number>();
  private nextId = 1;

  private key(id: number | string): number | string {
    const n = Number(id);
    return Number.isInteger(n) && n > 0 ? n : id;
  }

  create(data: Omit<T, "id">): T {
    const item = { ...data, id: this.nextId++, createdAt: new Date().toISOString(), updatedAt: null } as T;
    this.store.set(item.id, item);
    return structuredClone(item);
  }

  find(id: number | string): T | null {
    const item = this.store.get(this.key(id) as number);
    return item && !this.trashed.has(item.id) ? structuredClone(item) : null;
  }

  all({ page = 1, perPage = 10, filter, search, searchFields, sort }: QueryOptions<T> = {}): Paginated<T> {
    let items = [...this.store.values()].filter(it => !this.trashed.has(it.id));
    if (search && searchFields?.length) {
      const q = search.toLowerCase();
      items = items.filter(it => searchFields.some(f =>
        String(it[f] ?? "").toLowerCase().includes(q)));
    }
    if (filter) {
      for (const [k, v] of Object.entries(filter)) {
        items = items.filter(it => (it as Record<string, unknown>)[k] === v);
      }
    }
    const total = items.length;
    if (sort) {
      const dir = sort.dir === "desc" ? -1 : 1;
      const by = sort.by as string;
      items = [...items].sort((a, b) => {
        const av = (a as Record<string, unknown>)[by];
        const bv = (b as Record<string, unknown>)[by];
        return av !== undefined && av !== null && String(av) > String(bv) ? dir : -dir;
      });
    }
    const start = (page - 1) * perPage;
    return {
      data: items.slice(start, start + perPage).map(it => structuredClone(it)),
      meta: { total, page, perPage, lastPage: Math.max(1, Math.ceil(total / perPage)) },
    };
  }

  update(id: number | string, changes: Partial<T>): T | null {
    const k = this.key(id) as number;
    const item = this.store.get(k);
    if (!item || this.trashed.has(k)) return null;
    Object.assign(item, changes, { updatedAt: new Date().toISOString() });
    return structuredClone(item);
  }

  delete(id: number | string): boolean {                 // Soft Delete (#147)
    const k = this.key(id) as number;
    if (!this.store.has(k)) return false;
    this.trashed.add(k);
    return true;
  }

  restore(id: number | string): boolean {
    return this.trashed.delete(this.key(id) as number);
  }

  count(): number {
    return [...this.store.keys()].filter(id => !this.trashed.has(id)).length;
  }
}
