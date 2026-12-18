// 🎮 Controller System (#6) — کنترلرهای CMS
// منطق هر مسیر اینجاست؛ وابستگی‌ها از Container تزریق می‌شوند.

import { Validator, Rule } from "../validation/validator.js";
import { ArticleService, CategoryService } from "../cms/article.js";
import { CommentService, LikeService } from "../cms/social.js";
import { gate, ArticlePolicy } from "../auth/auth.js";

/** کارخانه‌ی سرویس‌ها — هر کنترلر سرویس‌هایش را از Container می‌گیرد (DI #8) */
export function makeControllers(container) {
  const events = container.resolve("events");

  const articles = new ArticleService(container.resolve("repo.articles"), events);
  const categories = new CategoryService(container.resolve("repo.categories"));
  const comments = new CommentService(container.resolve("repo.comments"));
  const likes = new LikeService(container.resolve("repo.likes"));
  const auth = container.resolve("auth");
  const queue = container.resolve("queue");

  return {
    // ---------------- Auth & User ----------------
    auth: {
      /** POST /register (#24) */
      register: (ctx) => {
        const data = new Validator({
          name: [Rule.required, Rule.min(3)],
          email: [Rule.required, Rule.email],
          password: [Rule.required, Rule.min(8), Rule.confirmed("password_confirm")],
        }).validate(ctx.request.body);
        const user = auth.register(data);
        // Queue (#169): ایمیل خوش‌آمد بعد از پاسخ ارسال می‌شود
        queue.push("email.welcome", async () => {
          ctx.app.emit("info", `📧 ایمیل خوش‌آمدگویی به ${data.email} (در پس‌زمینه)`);
        }, { email: data.email });
        return { message: "ثبت‌نام موفق", user };
      },

      /** POST /login (#23) */
      login: (ctx) => {
        const { email, password } = new Validator({
          email: [Rule.required, Rule.email],
          password: [Rule.required],
        }).validate(ctx.request.body);
        return auth.login(email, password);
      },

      /** POST /logout (#25) */
      logout: (ctx) => {
        const token = ctx.request.header("x-auth-token") ?? "";
        return { loggedOut: auth.logout(token) };
      },

      /** GET /me */
      me: (ctx) => ({ user: ctx.user }),
    },

    // ---------------- Articles ----------------
    articles: {
      /** GET /articles — لیست منتشرشده‌ها با فیلتر/جستجو/صفحه‌بندی */
      index: (ctx) => {
        const q = ctx.request.query;
        return articles.published({
          page: q.page ?? 1,
          perPage: q.perPage ?? 5,
          q: q.q ?? null,
          categoryId: q.categoryId,
          sort: q.sort,
        });
      },

      /** GET /articles/:id — شمارش بازدید (#57) */
      show: (ctx) => articles.read(ctx.request.params.id),

      /** POST /articles — نیاز به مجوز article.create (Gate #38) */
      store: (ctx) => {
        if (!gate(ctx.user, "article.create")) {
          throw Object.assign(new Error("برای ساخت مقاله مجوز ندارید"), { status: 403 });
        }
        const data = new Validator({
          title: [Rule.required, Rule.min(3), Rule.max(120)],
          content: [Rule.required, Rule.min(10)],
          categoryId: [Rule.number],
          slug: [Rule.slug],
        }).validate(ctx.request.body);
        return articles.create(ctx.user.id, data);
      },

      /** PUT /articles/:id — Policy (#37): فقط نویسنده یا admin */
      update: (ctx) => {
        const data = new Validator({
          title: [Rule.min(3)],
          content: [Rule.min(10)],
        }).validate(ctx.request.body);
        return articles.update(ctx.request.params.id, data, ctx.user, ArticlePolicy.update);
      },

      /** DELETE /articles/:id — Policy + Soft Delete */
      destroy: (ctx) => {
        articles.delete(ctx.request.params.id, ctx.user, ArticlePolicy.delete);
        return { deleted: true };
      },

      /** POST /articles/:id/publish — Draft → Published (#69→#70) */
      publish: (ctx) => articles.publish(ctx.request.params.id, ctx.user),
    },

    // ---------------- Social ----------------
    comments: {
      /** POST /articles/:id/comments */
      store: (ctx) => {
        const { content } = new Validator({
          content: [Rule.required, Rule.min(2)],
        }).validate(ctx.request.body);
        const comment = comments.add(ctx.request.params.id, ctx.user.id, content);
        // Event (#11): سیستم اعلان منتظر moderation است
        events.dispatch("comment.created", { comment });
        return { message: "دیدگاه ثبت شد و منتظر تأیید است", comment };
      },

      /** GET /articles/:id/comments — فقط تأییدشده‌ها */
      index: (ctx) => ({ data: comments.forArticle(ctx.request.params.id) }),

      /** PATCH /comments/:id/moderate — فقط admin/editor */
      moderate: (ctx) => {
        const decision = ctx.request.body.decision;
        return comments.moderate(ctx.request.params.id, decision, ctx.user);
      },
    },

    likes: {
      /** POST /articles/:id/like — toggle (#61) */
      toggle: (ctx) => {
        const result = likes.toggle(ctx.request.params.id, ctx.user.id);
        events.dispatch(result.liked ? "like.created" : "like.removed", {
          articleId: Number(ctx.request.params.id),
          userId: ctx.user.id,
        });
        return { ...result, totalLikes: likes.count(ctx.request.params.id) };
      },
    },

    // ---------------- Admin (#54) ----------------
    admin: {
      /** GET /admin/dashboard — آمار داشبورد (#55) */
      dashboard: (ctx) => ({
        articles: container.resolve("repo.articles").count(),
        pendingComments: comments.pending().length,
        users: auth.all().length,
      }),

      /** GET /admin/comments/pending */
      pendingComments: (ctx) => ({ data: comments.pending() }),
    },

    categories: {
      /** GET /categories */
      index: (ctx) => ({ data: categories.all() }),
      /** POST /categories */
      store: (ctx) => {
        const { name } = new Validator({ name: [Rule.required, Rule.min(2)] }).validate(ctx.request.body);
        return categories.create(name);
      },
    },
  };
}
