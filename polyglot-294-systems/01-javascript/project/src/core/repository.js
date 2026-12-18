// 🗃️ Repository System (#128) + Pagination (#138) + Soft Delete (#147)
// پیاده‌سازی in-memory با همان رابطی که یک MySQL/Mongo Repository می‌تواند جایگزین شود.

export class InMemoryRepository {
  #store = new Map();
  #softDeleted = new Set();   // Soft Delete (#147) — حذف منطقی
  #nextId = 1;

  create(data) {
    const item = { id: this.#nextId++, ...data, createdAt: new Date().toISOString(), updatedAt: null };
    this.#store.set(item.id, item);
    return structuredClone(item);
  }

  /** نرمال‌سازی id — پارامتر URL همیشه رشته است ("1" باید با 1 پیدا شود) */
  static #key(id) {
    const n = Number(id);
    return Number.isInteger(n) && n > 0 ? n : id;
  }

  find(id, { withTrashed = false } = {}) {
    const item = this.#store.get(InMemoryRepository.#key(id));
    if (!item) return null;
    if (!withTrashed && this.#softDeleted.has(item.id)) return null;
    return structuredClone(item);
  }

  /** جستجو/فیلتر/مرتب‌سازی/صفحه‌بندی — Filtering #141، Sorting #142، Pagination #138 */
  all({ page = 1, perPage = 10, filter = {}, sort = null, search = null, searchFields = [] } = {}) {
    let items = [...this.#store.values()].filter(it => !this.#softDeleted.has(it.id));
    if (search && searchFields.length) {
      const q = String(search).toLowerCase();
      items = items.filter(it => searchFields.some(f => String(it[f] ?? "").toLowerCase().includes(q)));
    }
    for (const [key, val] of Object.entries(filter)) {
      items = items.filter(it => it[key] === val);
    }
    const total = items.length;
    if (sort && sort.by) {
      const dir = sort.dir === "desc" ? -1 : 1;
      items.sort((a, b) => (a[sort.by] > b[sort.by] ? dir : -dir));
    }
    const start = (page - 1) * perPage;
    const data = items.slice(start, start + perPage).map(it => structuredClone(it));
    return { data, meta: { total, page: Number(page), perPage: Number(perPage), lastPage: Math.max(1, Math.ceil(total / perPage)) } };
  }

  update(id, changes) {
    const key = InMemoryRepository.#key(id);
    const item = this.#store.get(key);
    if (!item || this.#softDeleted.has(key)) return null;
    Object.assign(item, changes, { updatedAt: new Date().toISOString() });
    return structuredClone(item);
  }

  /** حذف منطقی (پیش‌فرض) یا فیزیکی */
  delete(id, { force = false } = {}) {
    const key = InMemoryRepository.#key(id);
    if (!this.#store.has(key)) return false;
    if (force) { this.#store.delete(key); this.#softDeleted.delete(key); }
    else this.#softDeleted.add(key);
    return true;
  }

  /** بازگردانی آیتم حذف‌شده‌ی منطقی */
  restore(id) { return this.#softDeleted.delete(id); }

  count({ withTrashed = false } = {}) {
    if (withTrashed) return this.#store.size;
    return [...this.#store.keys()].filter(id => !this.#softDeleted.has(id)).length;
  }
}
