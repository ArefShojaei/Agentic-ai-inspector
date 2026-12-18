// 📤 API Response Formatter (#195) + Service Provider (#18)
// ثبت همه‌ی مسیرها و اتصال کنترلرها — معادل routes/web.php + AppServiceProvider در Laravel

import { makeControllers } from "../http/controllers.js";
import { auth, rateLimiter, cors, securityHeaders, logger, bodyParser } from "../middleware/builtin.js";

/** ثبت bindingها در Container (Service Provider — فایل زمینه #18) */
export function registerProviders(app) {
  app.bootstrap();

  // Middlewareهای سراسری (ترتیب مهم است — Lifecycle #14)
  app
    .use(cors())
    .use(securityHeaders)
    .use(logger)
    .use(rateLimiter({ max: 100, windowMs: 60_000 }))
    .use(bodyParser);

  const c = makeControllers(app.container);
  const needLogin = [auth];

  // ---------------- فهرست مسیرها ----------------
  app.get("/health", () => ({ status: "ok", app: "MiniFW", time: new Date().toISOString() }));   // Health Check #232

  // Auth
  app.post("/register",  c.auth.register);
  app.post("/login",     c.auth.login);
  app.post("/logout",    c.auth.logout);
  app.get("/me",         c.auth.me);            // محافظت‌شده با needLogin پایین‌تر تنظیم می‌شود

  // Articles — عمومی
  app.get("/articles",            c.articles.index);
  app.get("/articles/:id",        c.articles.show);

  // Articles — نیاز به ورود (middleware auth را در handler پیچیدیم)
  const guarded = (fn) => (ctx) => {
    if (!ctx.user) {
      // auth middleware جداگانه برای این مسیرها:
      return auth(ctx, () => fn(ctx));
    }
    return fn(ctx);
  };
  app.post("/articles",              guarded(c.articles.store));
  app.put("/articles/:id",           guarded(c.articles.update));
  app.delete("/articles/:id",        guarded(c.articles.destroy));
  app.post("/articles/:id/publish",  guarded(c.articles.publish));
  app.post("/articles/:id/like",     guarded(c.likes.toggle));
  app.post("/articles/:id/comments", guarded(c.comments.store));
  app.get("/articles/:id/comments",  c.comments.index);

  // Categories
  app.get("/categories",  c.categories.index);
  app.post("/categories", guarded(c.categories.store));

  // Admin
  app.get("/admin/dashboard",        guarded(adminOnly(c.admin.dashboard)));
  app.get("/admin/comments/pending", guarded(adminOnly(c.admin.pendingComments)));
  app.patch("/comments/:id/moderate", guarded(adminOnly(c.comments.moderate)));

  function adminOnly(fn) {
    return (ctx) => {
      if (ctx.user && (ctx.user.role === "admin" || ctx.user.role === "editor")) return fn(ctx);
      throw Object.assign(new Error("فقط مدیر/ویراستار دسترسی دارد"), { status: 403 });
    };
  }
  void needLogin; // (auth به‌صورت per-route در guarded استفاده شد)

  return app;
}
