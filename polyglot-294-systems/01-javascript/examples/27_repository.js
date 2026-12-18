// مثال ۲۷: Repository System (#128) — دسترسی سازمان‌یافته به داده
// اجرا: node examples/27_repository.js

// فایل زمینه: Repository یک «لایه‌ی دسترسی داده» است تا Controllerها
// مستقیم با جزئیات دیتابیس کار نکنند. اینجا پیاده‌سازی in-memory؛
// در پروژه واقعی همین interface را با MySQL/Mongo عوض می‌کنید.

class InMemoryRepository {
  #store = new Map();
  #nextId = 1;

  create(data) {
    const item = { id: this.#nextId++, ...data, createdAt: new Date().toISOString() };
    this.#store.set(item.id, item);
    return item;
  }

  find(id) { return this.#store.get(id) ?? null; }

  all({ page = 1, perPage = 10, filter = {}, sort = null } = {}) {   // Pagination #138
    let items = [...this.#store.values()].filter(item =>
      Object.entries(filter).every(([k, v]) => item[k] === v));
    if (sort) items.sort((a, b) => (a[sort.by] > b[sort.by] ? sort.dir : -sort.dir));
    const total = items.length;
    const start = (page - 1) * perPage;
    return { data: items.slice(start, start + perPage), total, page, perPage };
  }

  update(id, changes) {
    const item = this.#store.get(id);
    if (!item) return null;
    Object.assign(item, changes, { updatedAt: new Date().toISOString() });
    return item;
  }

  delete(id) { return this.#store.delete(id); }

  count() { return this.#store.size; }
}

// ---------------- استفاده ----------------
const articles = new InMemoryRepository();

articles.create({ title: "آموزش JS",    category: "frontend", views: 320 });
articles.create({ title: "آموزش Go",    category: "backend",  views: 180 });
articles.create({ title: "آموزش Django", category: "backend", views: 500 });

console.log("همه:", articles.all().data.map(a => a.title));
console.log("بک‌اند:", articles.all({ filter: { category: "backend" } }).data.map(a => a.title));

const popular = articles.all({ sort: { by: "views", dir: -1 } });
console.log("مرتب‌سازی بر اساس بازدید:", popular.data.map(a => `${a.title}(${a.views})`));

console.log("update:", articles.update(2, { title: "آموزش Go پیشرفته" }).title);
console.log("find(2):", articles.find(2).title);
console.log("delete(1):", articles.delete(1));
console.log("count:", articles.count());

// Pagination با ۲۵ آیتم آزمایشی:
const bigRepo = new InMemoryRepository();
for (let i = 1; i <= 25; i++) bigRepo.create({ title: `مقاله ${i}`, category: "test" });
const page2 = bigRepo.all({ page: 2, perPage: 10 });
console.log(`صفحه ۲: ${page2.data.length} آیتم از ${page2.total} — از «${page2.data[0].title}»`);

// نکته: Controller هرگز نمی‌داند داده از کجاست؛ برای تست کافی است
// یک Repository فیک بگذارید — همین جدایی، قلب لایه‌بندی فایل زمینه است.
