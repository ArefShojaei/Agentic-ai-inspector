// ─────────────────────────────────────────────────────────────
// Controller#6 — منطق هر مسیر + Service Provider#18 (ثبت مسیرها و middlewareها)
// namespace Mini.Core.Controllers
// ─────────────────────────────────────────────────────────────
namespace Mini.Core.Controllers;

using Mini.Auth;
using Mini.Cms;
using Mini.Core;

public class App
{
    private readonly IContainer _c;
    public Router Router { get; } = new();
    public Pipeline Pipeline { get; } = new();
    public List<string> AuditTrail { get; } = new();
    public List<(string method, string path, int status, int ms)> AccessLog { get; } = new();

    public App(IContainer container) => _c = container;

    // ── Service Provider#18: بوت‌کردن سرویس‌ها و مسیرها ──
    public App Bootstrap()
    {
        var config = _c.Get<Config>();
        var auth = _c.Get<AuthService>();
        var cms = _c.Get<CmsService>();
        var rateLimiter = new RateLimiter(50);
        var logger = _c.Get<Logger>();

        // Observerها (Event#13) — ثبت audit برای هر رویداد
        foreach (var ev in new[] { "article.created", "article.published", "article.updated",
                                   "article.deleted", "comment.created", "comment.moderated",
                                   "like.added", "like.removed", "auth.login", "auth.register" })
            _c.Get<EventBus>().On(ev, payload => AuditTrail.Add($"{ev}: {payload}"));

        // ── Routing#1: ثبت مسیرها ──
        Router.Map("GET", "/health", _ => Response.Json(200, new { status = "ok", app = config.AppName, env = config.AppEnv }));

        Router.Map("POST", "/register", req =>
        {
            var user = auth.Register(
                req.Body.GetValueOrDefault("name", ""),
                req.Body.GetValueOrDefault("email", ""),
                req.Body.GetValueOrDefault("password", ""),
                Role.Reader);
            _c.Get<EventBus>().Emit("auth.register", $"user:{user.Id} ({user.Email})");
            return Response.Json(200, new { message = "ثبت‌نام موفق", user = new { user.Id, user.Name, user.Email, role = user.Role.ToString() } });
        });

        Router.Map("POST", "/login", req =>
        {
            var (user, token) = auth.Login(req.Body.GetValueOrDefault("email", ""), req.Body.GetValueOrDefault("password", ""));
            _c.Get<EventBus>().Emit("auth.login", $"user:{user.Id} ({user.Email})");
            return Response.Json(200, new { token, user = new { user.Id, user.Name, user.Email, role = user.Role.ToString() } });
        });

        Router.Map("GET", "/articles", req =>
        {
            int page = int.TryParse(req.Body.GetValueOrDefault("page", "1"), out var p) ? Math.Max(1, p) : 1;
            var all = _c.Get<ArticleRepository>().All(a => a.Status == "published");
            var total = all!.Count;
            var items = all.Skip((page - 1) * config.PageSize).Take(config.PageSize)
                           .Select(a => new { a.Id, a.Title, a.Slug, a.Status, a.AuthorId, likes = cms.LikeCount(a.Id) })
                           .ToList();
            return Response.Json(200, new { data = items, page, perPage = config.PageSize, total, totalPages = (int)Math.Ceiling(total / (double)config.PageSize) });
        });

        Router.Map("POST", "/articles", req =>
        {
            RequirePermission(req, Permissions.Required, "articles.create");
            var article = cms.CreateArticle(req.UserId,
                req.Body.GetValueOrDefault("title", ""),
                req.Body.GetValueOrDefault("body", ""));
            return Response.Json(201, new { message = "مقاله ساخته شد (پیش‌نویس)", article });
        });

        Router.Map("PUT", "/articles/{id}", req =>
        {
            RequirePermission(req, Permissions.Required, "articles.update");
            var article = cms.UpdateArticle(GetId(req), req.Body.GetValueOrDefault("title", ""),
                                            req.Body.GetValueOrDefault("body", ""));
            EnforcePolicy(req, article);          // Policy#37: نویسنده‌ی خودش
            return Response.Json(200, new { message = "مقاله به‌روزرسانی شد", article });
        });

        Router.Map("DELETE", "/articles/{id}", req =>
        {
            RequirePermission(req, Permissions.Required, "articles.delete");
            var article = _c.Get<ArticleRepository>().Find(GetId(req))
                ?? throw new HttpException(404, "مقاله یافت نشد");
            EnforcePolicy(req, article);
            cms.DeleteArticle(GetId(req));
            return Response.Json(200, new { message = $"مقاله {GetId(req)} حذف (نرم) شد" });
        });

        Router.Map("POST", "/articles/{id}/comments", req =>
        {
            RequirePermission(req, Permissions.Required, "comments.create");
            var comment = cms.AddComment(GetId(req), req.UserId, req.Body.GetValueOrDefault("text", ""));
            return Response.Json(201, new { message = "دیدگاه ثبت شد (در انتظار تأیید)", comment });
        });

        Router.Map("PATCH", "/comments/{id}/moderate", req =>
        {
            RequirePermission(req, Permissions.Required, "comments.moderate");
            var comment = cms.Moderate(GetId(req), req.Body.GetValueOrDefault("decision", ""));
            return Response.Json(200, new { message = "نتیجه‌ی بازبینی", comment });
        });

        Router.Map("POST", "/articles/{id}/like", req =>
        {
            RequirePermission(req, Permissions.Required, "likes.create");
            bool liked = cms.ToggleLike(GetId(req), req.UserId);
            return Response.Json(200, new { message = liked ? "لایک ثبت شد" : "لایک برداشته شد", likes = cms.LikeCount(GetId(req)) });
        });

        Router.Map("GET", "/admin/dashboard", req =>
        {
            RequirePermission(req, Permissions.Required, "admin.dashboard");
            return Response.Json(200, cms.Dashboard());
        });

        // ── Middleware#5: از بیرونی به درونی ──
        Pipeline
            .Use((req, next) =>                                        // 1) لاگ دسترسی
            {
                var sw = System.Diagnostics.Stopwatch.StartNew();
                var res = next();
                sw.Stop();
                AccessLog.Add((req.Method, req.Path, res.Status, (int)sw.ElapsedMilliseconds));
                return res;
            })
            .Use((req, next) =>                                        // 2) rate limiter
                rateLimiter.Allow(req.Path) ? next()
                    : Response.Error(429, "تعداد درخواست‌ها زیاد است — بعداً تلاش کنید"))
            .Use((req, next) =>                                        // 3) auth: token → user
            {
                var user = auth.ByToken(req.Token);
                if (user != null) req.UserId = user.Id;
                return next();
            })
            .Run(req =>                                                // 4) terminal: router
            {
                var matched = Router.Match(req);
                if (matched is null) throw new HttpException(404, $"مسیر «{req.Method} {req.Path}» یافت نشد");
                logger.Info($"{req.Method} {req.Path} → handler اجرا شد");
                return matched.Value.Handler(req);
            });
        return this;
    }

    public Response Handle(Request req)
    {
        try
        {
            return Pipeline.Handle(req);
        }
        catch (HttpException ex)                    // Exception Handler#15
        {
            return Response.Error(ex.Status, ex.Message);
        }
        catch (Exception ex)
        {
            return Response.Error(500, $"خطای داخلی: {ex.Message}");
        }
    }

    // چک Permission#36: باید لاگین باشد و حداقلِ نقش را داشته باشد
    private void RequirePermission(Request req, Dictionary<string, Role> table, string action)
    {
        var user = _c.Get<AuthService>().ByToken(req.Token)
            ?? throw new HttpException(401, "ابتدا وارد شوید (token لازم است)");
        if (!(table.TryGetValue(action, out var min) && user.Role >= min))
            throw new HttpException(403, $"نقش «{user.Role}» برای «{action}» کافی نیست");
    }

    // چک Policy#37 (نویسنده‌ی خودش) — بعد از تغییر
    private void EnforcePolicy(Request req, Article article)
    {
        var user = _c.Get<AuthService>().ByToken(req.Token);
        if (user == null || !Policies.CanUpdate(user, article))
            throw new HttpException(403, "فقط نویسنده‌ی خودش (یا admin) می‌تواند");
    }

    private static int GetId(Request req) =>
        int.TryParse(req.RouteParam, out var id) && id > 0
            ? id
            : throw new HttpException(422, "id: شناسه‌ی مسیر نامعتبر است");
}
