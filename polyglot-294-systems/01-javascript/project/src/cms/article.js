// 📝 Article System (#57) + Category System (#58) + Slug Manager (#72)
// Publish/Draft (#69/#70) و Eventهای چرخه‌ی حیات مقاله

export class ArticleService {
  #repo;
  #events;

  constructor(repo, events) {     // DI: repository + event dispatcher
    this.#repo = repo;
    this.#events = events;
  }

  /** ساخت slug خوانا از عنوان (#72) */
  static slugify(title) {
    return String(title)
      .toLowerCase()
      .trim()
      .replace(/[\s_]+/g, "-")
      .replace(/[^a-z0-9\u0600-\u06FF-]/g, "")
      .replace(/-{2,}/g, "-")
      .replace(/^-|-$/g, "");
  }

  /** ساخت مقاله (Draft System #69 — پیش‌فرض published نیست) */
  create(userId, data) {
    const article = this.#repo.create({
      title: data.title,
      slug: data.slug ?? ArticleService.slugify(data.title),
      content: data.content ?? "",
      categoryId: data.categoryId ?? null,
      authorId: userId,
      status: data.status ?? "draft",      // draft | published
      views: 0,
    });
    this.#events.dispatch("article.created", { article });
    return article;
  }

  /** انتشار (#70) — رویداد article.published اعلان‌ها را راه می‌اندازد */
  publish(articleId, user) {
    const article = this.#repo.find(articleId);
    if (!article) throw Object.assign(new Error("مقاله یافت نشد"), { status: 404 });
    if (article.authorId !== user.id && user.role !== "admin") {
      throw Object.assign(new Error("فقط نویسنده یا مدیر می‌تواند منتشر کند"), { status: 403 });
    }
    const updated = this.#repo.update(articleId, { status: "published", publishedAt: new Date().toISOString() });
    this.#events.dispatch("article.published", { article: updated, actor: user });
    return updated;
  }

  /** مشاهده — شمارش بازدید فقط برای مقاله‌ی منتشرشده */
  read(articleId) {
    const article = this.#repo.find(articleId);
    if (!article || article.status !== "published") {
      throw Object.assign(new Error("مقاله یافت نشد یا منتشر نشده"), { status: 404 });
    }
    this.#repo.update(articleId, { views: article.views + 1 });
    return this.#repo.find(articleId);
  }

  /** لیست عمومی — فقط published + فیلتر/جستجو/مرتب‌سازی/صفحه‌بندی */
  published(query = {}) {
    const result = this.#repo.all({
      page: query.page ?? 1,
      perPage: query.perPage ?? 5,
      filter: { status: "published", ...(query.categoryId ? { categoryId: Number(query.categoryId) } : {}) },
      search: query.q ?? null,
      searchFields: ["title", "slug", "content"],
      sort: query.sort === "oldest" ? { by: "createdAt", dir: 1 } : { by: "id", dir: -1 },
    });
    return result;
  }

  /** لیست کامل برای پنل مدیریت (#54) */
  all(query = {}) {
    return this.#repo.all({ page: query.page ?? 1, perPage: query.perPage ?? 10 });
  }

  update(articleId, changes, user, policy) {
    const article = this.#repo.find(articleId);
    if (!article) throw Object.assign(new Error("مقاله یافت نشد"), { status: 404 });
    if (policy && !policy(user, article)) {
      throw Object.assign(new Error("این مقاله را نمی‌توانید ویرایش کنید"), { status: 403 });
    }
    const updated = this.#repo.update(articleId, changes);
    this.#events.dispatch("article.updated", { article: updated, actor: user });
    return updated;
  }

  delete(articleId, user, policy) {
    const article = this.#repo.find(articleId);
    if (!article) throw Object.assign(new Error("مقاله یافت نشد"), { status: 404 });
    if (policy && !policy(user, article)) {
      throw Object.assign(new Error("این مقاله را نمی‌توانید حذف کنید"), { status: 403 });
    }
    this.#repo.delete(articleId);                     // Soft Delete
    this.#events.dispatch("article.deleted", { articleId, actor: user });
    return true;
  }
}

export class CategoryService {
  #repo;
  constructor(repo) { this.#repo = repo; }

  create(name) {
    if (this.#repo.all({ filter: { name }, perPage: 1 }).data.length > 0) {
      throw Object.assign(new Error("این دسته قبلاً ثبت شده است"), { status: 409 });
    }
    return this.#repo.create({ name });
  }

  all() { return this.#repo.all({ perPage: 100 }).data; }
}
