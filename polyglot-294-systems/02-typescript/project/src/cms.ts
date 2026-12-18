// 📝 CMS — Article/Category/Comment/Like — #57..#72
import type { IRepository } from "./types.js";
import type { EventDispatcher } from "./events.js";
import type { AuthUser } from "./types.js";
import { AppError, can, NotFoundError } from "./types.js";
import { ArticlePolicy } from "./auth.js";

export interface Article extends Record<string, unknown> {
  id: number;
  title: string;
  slug: string;
  content: string;
  categoryId: number | null;
  authorId: number;
  status: "draft" | "published";
  views: number;
}

export interface Category { id: number; name: string }
export interface Comment {
  id: number; articleId: number; userId: number;
  content: string; status: "pending" | "approved" | "rejected";
}
export interface Like { id: number; articleId: number; userId: number }

export class ArticleService {
  constructor(
    private repo: IRepository<Article>,
    private events: EventDispatcher,
  ) {}

  static slugify(title: string): string {                      // Slug #72
    return title.toLowerCase().trim()
      .replace(/[\s_]+/g, "-")
      .replace(/-{2,}/g, "-")
      .replace(/^-|-$/g, "");
  }

  create(userId: number, data: { title: string; content: string; categoryId?: number; slug?: string }): Article {
    const article = this.repo.create({
      title: data.title,
      slug: data.slug ?? ArticleService.slugify(data.title),
      content: data.content,
      categoryId: data.categoryId ?? null,
      authorId: userId,
      status: "draft",                                          // Draft #69
      views: 0,
    });
    this.events.dispatch("article.created", { articleId: article.id, title: article.title });
    return article;
  }

  publish(articleId: number | string, user: AuthUser): Article {
    const article = this.repo.find(articleId);
    if (!article) throw new NotFoundError("مقاله");
    if (!(user.role === "admin" || article.authorId === user.id)) {
      throw new AppError("فقط نویسنده یا مدیر می‌تواند منتشر کند", 403);
    }
    const updated = this.repo.update(articleId, {
      status: "published",
    })!;
    this.events.dispatch("article.published", { articleId: updated.id, title: updated.title });
    return updated;
  }

  read(articleId: number | string): Article {
    const article = this.repo.find(articleId);
    if (!article || article.status !== "published") throw new NotFoundError("مقاله");
    return this.repo.update(articleId, { views: article.views + 1 })!;
  }

  published(query: { page?: number; perPage?: number; q?: string; categoryId?: number } = {}) {
    return this.repo.all({
      page: query.page ?? 1,
      perPage: query.perPage ?? 5,
      filter: { status: "published", ...(query.categoryId ? { categoryId: query.categoryId } : {}) },
      search: query.q,
      searchFields: ["title", "content"],
      sort: { by: "id", dir: "desc" },
    });
  }

  update(articleId: number | string, changes: { title?: string; content?: string }, user: AuthUser): Article {
    const article = this.repo.find(articleId);
    if (!article) throw new NotFoundError("مقاله");
    if (!ArticlePolicy.update(user, article)) throw new AppError("اجازه‌ی ویرایش ندارید", 403);
    const updated = this.repo.update(articleId, changes)!;
    this.events.dispatch("article.updated", { articleId: updated.id });
    return updated;
  }

  delete(articleId: number | string, user: AuthUser): true {
    const article = this.repo.find(articleId);
    if (!article) throw new NotFoundError("مقاله");
    if (!ArticlePolicy.delete(user, article)) throw new AppError("اجازه‌ی حذف ندارید", 403);
    this.repo.delete(articleId);                               // Soft Delete
    this.events.dispatch("article.deleted", { articleId: article.id });
    return true;
  }
}

export class CategoryService {
  constructor(private repo: IRepository<Category>) {}
  create(name: string): Category {
    if (this.repo.all({ filter: { name } }).data.length > 0) {
      throw new AppError("این دسته قبلاً ثبت شده", 409);
    }
    return this.repo.create({ name });
  }
  all(): Category[] { return this.repo.all({ perPage: 100 }).data; }
}

export class CommentService {
  constructor(private repo: IRepository<Comment>, private events: EventDispatcher) {}

  add(articleId: number | string, userId: number, content: string): Comment {
    if (content.trim().length < 2) throw new AppError("متن دیدگاه خیلی کوتاه است", 422);
    const comment = this.repo.create({ articleId: Number(articleId), userId, content: content.trim(), status: "pending" });
    this.events.dispatch("comment.created", { commentId: comment.id, articleId: comment.articleId });
    return comment;
  }

  moderate(commentId: number | string, decision: "approved" | "rejected", user: AuthUser): Comment {
    if (!can(user, "comment.moderate")) throw new AppError("مجوز مدیریت دیدگاه ندارید", 403);
    const updated = this.repo.update(commentId, { status: decision });
    if (!updated) throw new NotFoundError("دیدگاه");
    return updated;
  }

  forArticle(articleId: number | string): Comment[] {
    return this.repo.all({ filter: { articleId: Number(articleId), status: "approved" }, perPage: 100 }).data;
  }

  pending(): Comment[] { return this.repo.all({ filter: { status: "pending" }, perPage: 100 }).data; }
}

export class LikeService {
  constructor(private repo: IRepository<Like>, private events: EventDispatcher) {}

  toggle(articleId: number | string, userId: number): { liked: boolean; total: number } {
    const existing = this.repo.all({ filter: { articleId: Number(articleId), userId } }).data[0];
    let liked: boolean;
    if (existing) {
      this.repo.delete(existing.id);
      liked = false;
    } else {
      this.repo.create({ articleId: Number(articleId), userId });
      liked = true;
    }
    const total = this.repo.all({ filter: { articleId: Number(articleId) }, perPage: 1000 }).data.length;
    this.events.dispatch("like.toggled", { articleId: Number(articleId), userId, liked });
    return { liked, total };
  }
}
