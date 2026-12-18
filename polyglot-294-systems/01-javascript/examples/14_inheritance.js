// درس ۱۴: وراثت — extends ،super ،override و کلاس‌های abstract مانند
// اجرا: node examples/14_inheritance.js

// سلسله‌مراتب مربوط به Repository System (#128) فایل زمینه:
// همه Repositoryها «قرارداد» یکسانی دارند (all/find/create/delete)
// اما پیاده‌سازی متفاوت — اینجا: حافظه درون‌برنامه‌ای.

class BaseRepository {
  constructor() {
    if (new.target === BaseRepository) {          // شبیه abstract کردن کلاس
      throw new Error("BaseRepository را نمی‌توان مستقیم نمونه‌سازی کرد");
    }
    this.items = new Map();
    this.nextId = 1;
  }

  all() { return [...this.items.values()]; }
  find(id) { return this.items.get(id) ?? null; }

  create(data) {
    const item = { id: this.nextId++, ...data, createdAt: new Date().toISOString() };
    this.items.set(item.id, item);
    return item;
  }

  delete(id) { return this.items.delete(id); }
}

class ArticleRepository extends BaseRepository {   // وراثت
  constructor() {
    super();                                       // فراخوانی constructor والد
    this.softDeleted = new Set();
  }

  // override — حذف منطقی (Soft Delete #147 فایل زمینه):
  delete(id) {
    const item = this.find(id);
    if (!item) return false;
    this.softDeleted.add(id);
    return true;
  }

  // متد جدیدِ مخصوص این زیرکلاس:
  published() {
    return this.all().filter(a => a.published && !this.softDeleted.has(a.id));
  }
}

const repo = new ArticleRepository();
repo.create({ title: "یادگیری JS", published: true });
repo.create({ title: "پیشرفته JS", published: false });

console.log("همه:", repo.all().length);
console.log("منتشرشده‌ها:", repo.published().map(a => a.title));

try {
  new BaseRepository();        // خطا — کلاس پایه abstract است
} catch (e) {
  console.log("خطا:", e.message);
}
