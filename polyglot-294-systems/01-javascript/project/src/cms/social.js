// 💬 Comment System (#60) + Like System (#61) — مدل‌های CMS
// Comment: با وضعیت moderation (#66) — Like: یک‌بار به‌ازای هر کاربر

export class CommentService {
  #repo;

  constructor(repo) { this.#repo = repo; }   // DI — از Container تزریق می‌شود

  /** ثبت دیدگاه — تا تأیید مدیر منتشر نمی‌شود (Moderation System #66) */
  add(articleId, userId, content) {
    if (!content || content.trim().length < 2) {
      throw Object.assign(new Error("متن دیدگاه خیلی کوتاه است"), { status: 422 });
    }
    const comment = this.#repo.create({
      articleId: Number(articleId),
      userId,
      content: content.trim(),
      status: "pending",           // pending | approved | rejected
    });
    return comment;
  }

  /** تأیید/رد توسط مدیر یا editor */
  moderate(commentId, decision, user) {
    if (!["approved", "rejected"].includes(decision)) {
      throw Object.assign(new Error("تصمیم نامعتبر"), { status: 422 });
    }
    if (user.role !== "admin" && user.role !== "editor") {
      throw Object.assign(new Error("برای مدیریت دیدگاه‌ها مجوز ندارید"), { status: 403 });
    }
    const updated = this.#repo.update(commentId, { status: decision, moderatedBy: user.id });
    if (!updated) throw Object.assign(new Error("دیدگاه یافت نشد"), { status: 404 });
    return updated;
  }

  /** فقط دیدگاه‌های تأییدشده برای عموم */
  forArticle(articleId) {
    return this.#repo.all({ filter: { articleId: Number(articleId), status: "approved" }, perPage: 100 }).data;
  }

  /** صف moderation برای پنل مدیریت */
  pending() {
    return this.#repo.all({ filter: { status: "pending" }, perPage: 100 }).data;
  }
}

export class LikeService {
  #repo;

  constructor(repo) { this.#repo = repo; }

  /** like/unlike toggle — هر کاربر هر مقاله را یک‌بار */
  toggle(articleId, userId) {
    const existing = this.#repo.all({
      filter: { articleId: Number(articleId), userId },
      perPage: 1,
    }).data[0];

    if (existing) {
      this.#repo.delete(existing.id, { force: true });
      return { liked: false };
    }
    this.#repo.create({ articleId: Number(articleId), userId });
    return { liked: true };
  }

  count(articleId) {
    return this.#repo.all({ filter: { articleId: Number(articleId) }, perPage: 1000 }).data.length;
  }

  hasLiked(articleId, userId) {
    return this.#repo.all({ filter: { articleId: Number(articleId), userId }, perPage: 1 }).data.length > 0;
  }
}
