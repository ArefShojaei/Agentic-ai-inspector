// 🎮 Controllers + 📤 Service Provider — ثبت مسیرها (#6 + #18)
import type { Application } from "./application.js";
import type { Handler, Context } from "./types.js";
import { Validator, Rule } from "./validation.js";
import { ArticleService, CategoryService, CommentService, LikeService } from "./cms.js";
import type { Article } from "./cms.js";
import type { IRepository } from "./types.js";
import { auth, roleGuard, logger, rateLimiter, cors, securityHeaders } from "./middlewares.js";
import { AppError, can } from "./types.js";

export function makeControllers(app: Application) {
  const c = app.container;
  const events = app.events;
  const articles = new ArticleService(c.resolve("repo.articles"), events);
  const categories = new CategoryService(c.resolve("repo.categories"));
  const comments = new CommentService(c.resolve("repo.comments"), events);
  const likes = new LikeService(c.resolve("repo.likes"), events);
  const queue = c.resolve<import("./queue.js").Queue>("queue");
  const authService = app.auth;
  const articlesRepo = c.resolve<IRepository<Article>>("repo.articles");

  const guarded = (fn: Handler): Handler => (ctx) => {
    // auth middleware inline برای مسیرهای محافظت‌شده:
    const viaAuth = auth(ctx, () => fn(ctx) as never) as unknown;
    return viaAuth as ReturnType<Handler>;
  };

  return {
    health: (): Record<string, unknown> => ({ status: "ok", app: "MiniFW-TS" }),

    auth: {
      register: (ctx: Context) => {
        const data = new Validator({
          name: [Rule.required, Rule.min(3)],
          email: [Rule.required, Rule.email],
          password: [Rule.required, Rule.min(8), Rule.confirmed("password_confirm")],
        }).validate(ctx.request.body) as { name: string; email: string; password: string };
        const user = authService.register(data.name, data.email, data.password);
        queue.push("email.welcome", { email: data.email }, async (p: { email: string }) => {
          app.emit("info", `📧 ایمیل خوش‌آمد به ${p.email} (پس‌زمینه)`);
        });
        return { message: "ثبت‌نام موفق", user };
      },
      login: (ctx: Context) => {
        const data = new Validator({
          email: [Rule.required, Rule.email],
          password: [Rule.required],
        }).validate(ctx.request.body) as { email: string; password: string };
        return authService.login(data.email, data.password);
      },
      logout: (ctx: Context) => {
        const token = ctx.request.headers["x-auth-token"] ?? "";
        return { loggedOut: authService.logout(token) };
      },
      me: (ctx: Context) => ({ user: ctx.user }),
    },

    articles: {
      index: (ctx: Context): Record<string, unknown> => articles.published({
        page: Number(ctx.request.query.page ?? 1),
        perPage: Number(ctx.request.query.perPage ?? 5),
        q: ctx.request.query.q,
      }) as unknown as Record<string, unknown>,
      show: (ctx: Context): Record<string, unknown> => articles.read(ctx.request.params.id) as unknown as Record<string, unknown>,
      store: (ctx: Context) => {
        if (!can(ctx.user, "article.create")) throw new AppError("مجوز ساخت مقاله ندارید", 403);
        const data = new Validator({
          title: [Rule.required, Rule.min(3)],
          content: [Rule.required, Rule.min(10)],
          categoryId: [Rule.number],
        }).validate(ctx.request.body) as { title: string; content: string; categoryId?: number };
        return articles.create(ctx.user!.id, data) as unknown as Record<string, unknown>;
      },
      update: (ctx: Context) => {
        const data = new Validator({
          title: [Rule.min(3)],
          content: [Rule.min(10)],
        }).validate(ctx.request.body) as { title?: string; content?: string };
        return articles.update(ctx.request.params.id, data, ctx.user!) as unknown as Record<string, unknown>;
      },
      destroy: (ctx: Context) => {
        articles.delete(ctx.request.params.id, ctx.user!);
        return { deleted: true };
      },
      publish: (ctx: Context): Record<string, unknown> => articles.publish(ctx.request.params.id, ctx.user!) as unknown as Record<string, unknown>,
    },

    comments: {
      store: (ctx: Context) => {
        const data = new Validator({ content: [Rule.required, Rule.min(2)] })
          .validate(ctx.request.body) as { content: string };
        const comment = comments.add(ctx.request.params.id, ctx.user!.id, data.content) as unknown as Record<string, unknown>;
        return { message: "دیدگاه ثبت شد و منتظر تأیید است", comment };
      },
      index: (ctx: Context) => ({ data: comments.forArticle(ctx.request.params.id) }),
      moderate: (ctx: Context) => {
        const decision = ctx.request.body.decision === "approved" ? "approved" as const : "rejected" as const;
        return comments.moderate(ctx.request.params.id, decision, ctx.user!) as unknown as Record<string, unknown>;
      },
    },

    likes: {
      toggle: (ctx: Context): Record<string, unknown> => likes.toggle(ctx.request.params.id, ctx.user!.id),
    },

    categories: {
      index: () => ({ data: categories.all() }),
      store: (ctx: Context) => {
        const data = new Validator({ name: [Rule.required, Rule.min(2)] })
          .validate(ctx.request.body) as { name: string };
        return categories.create(data.name) as unknown as Record<string, unknown>;
      },
    },

    admin: {
      dashboard: (): Record<string, unknown> => ({
        articles: articlesRepo.count(),
        pendingComments: comments.pending().length,
        users: authService.all().length,
      }),
      pendingComments: () => ({ data: comments.pending() }),
    },
  };
}

/** Service Provider (#18) — نصب middlewareها و مسیرها */
export function registerProviders(app: Application): Application {
  app.bootstrap();
  app.use(cors()).use(securityHeaders).use(logger).use(rateLimiter({ max: 100 }));

  const c = makeControllers(app);

  app.get("/health", c.health);
  app.post("/register", c.auth.register);
  app.post("/login", c.auth.login);
  app.post("/logout", c.auth.logout);

  app.get("/articles", c.articles.index);
  app.get("/articles/:id", c.articles.show);
  app.get("/articles/:id/comments", c.comments.index);
  app.get("/categories", c.categories.index);

  // محافظت‌شده — pipeline: auth سپس roleGuard سپس handler
  const authed = (fn: Handler): Handler => (ctx) => {
    const step1 = auth(ctx, () => fn(ctx) as never);
    return step1 as unknown as ReturnType<Handler>;
  };
  // staff = auth + roleGuard با هم:
  const staffOnly = (fn: Handler): Handler => (ctx) => {
    const step1 = auth(ctx, () =>
      roleGuard("admin", "editor")(ctx, () => fn(ctx) as never) as never);
    return step1 as unknown as ReturnType<Handler>;
  };

  app.post("/articles", authed(c.articles.store));
  app.put("/articles/:id", authed(c.articles.update));
  app.delete("/articles/:id", authed(c.articles.destroy));
  app.post("/articles/:id/publish", authed(c.articles.publish));
  app.post("/articles/:id/like", authed(c.likes.toggle));
  app.post("/articles/:id/comments", authed(c.comments.store));
  app.post("/categories", authed(c.categories.store));
  app.get("/me", authed(c.auth.me));
  app.get("/admin/dashboard", staffOnly(c.admin.dashboard));
  app.get("/admin/comments/pending", staffOnly(c.admin.pendingComments));
  app.patch("/comments/:id/moderate", staffOnly(c.comments.moderate));

  return app;
}
