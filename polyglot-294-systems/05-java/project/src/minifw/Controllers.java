// ---------------- Controller System (#6) + Exception Handler (#15) ----------------
// کنترلرهای CMS: منطق هر مسیر — با تزریق وابستگی‌ها از Container (DI #8)

package minifw;

import java.util.LinkedHashMap;
import java.util.Map;
import java.util.Optional;

public class Controllers {
    private final AuthService auth;
    private final Repository<Cms.Article> articles;
    private final Repository<Cms.Comment> comments;
    private final Repository<Cms.Like> likes;
    private final EventBus events;
    private final JobQueue queue;
    private final Logger logger;

    public Controllers(AuthService auth, Repository<Cms.Article> articles,
                       Repository<Cms.Comment> comments, Repository<Cms.Like> likes,
                       EventBus events, JobQueue queue, Logger logger) {
        this.auth = auth;
        this.articles = articles;
        this.comments = comments;
        this.likes = likes;
        this.events = events;
        this.queue = queue;
        this.logger = logger;
    }

    // ---------- helperها ----------
    private Optional<AuthService.User> requireUser(String token) {
        return auth.user(token);
    }

    private static Request.Response json404(String what) { return Request.Response.notFound(what); }

    // ---------- POST /register (#24) ----------
    public Request.Response register(Request req) {
        var v = new Validator()
            .field("name", Validator.required(), Validator.min(2))
            .field("email", Validator.required(), Validator.email())
            .field("password", Validator.required(), Validator.strongPassword());
        Request.Response err = v.validateOrFail(req.body());
        if (err != null) return err;                                   // 422

        String result = auth.register(req.input("email"), req.input("name"),
                                       req.input("password"), Roles.Role.READER);
        // انتقال نقش (نمایانگر: در سیستم واقعی این کار توسط ادمین انجام می‌شود)
        String role = req.input("role");
        if (role != null) {
            auth.assignRole(req.input("email"), Roles.Role.valueOf(role.toUpperCase()));
        }
        if ("409".equals(result))
            return Request.Response.json(409, "{\"error\":\"ایمیل قبلاً ثبت شده\"}");

        events.dispatch(new EventBus.Event("user.registered",
            Map.of("email", req.input("email"), "name", req.input("name"))));
        return Request.Response.created("{\"user\":\"" + req.input("name") + "\"}");
    }

    // ---------- POST /login (#23) ----------
    public Request.Response login(Request req) {
        Optional<String> token = auth.login(req.input("email"), req.input("password"));
        if (token.isEmpty())
            return Request.Response.json(401, "{\"error\":\"ایمیل یا رمز نادرست\"}");
        return Request.Response.ok("{\"token\":\"" + token.get() + "\"}");
    }

    // ---------- POST /logout (#25) ----------
    public Request.Response logout(Request req) {
        boolean ok = auth.logout(req.token());
        return ok ? Request.Response.ok("{\"logout\":true}")
                  : Request.Response.noAuth();
    }

    // ---------- GET /articles ----------
    public Request.Response listArticles(Request req) {
        String q = req.params().containsKey("q") ? req.params().get("q") : req.input("q");
        String pageStr = req.params().containsKey("page") ? req.params().get("page") : req.input("page");
        int page = pageStr != null && pageStr.matches("\\d+") ? Integer.parseInt(pageStr) : 1;
        var result = articles.paginate(page, 2,
            a -> a.status() == Cms.Status.PUBLISHED
              && (q == null || a.title().contains(q)),
            (a1, a2) -> Long.compare(a2.id(), a1.id()));
        StringBuilder sb = new StringBuilder("مقالات صفحه " + page + "/" + result.pages()
            + " (مجموع=" + result.total() + "): ");
        result.items().forEach(a -> sb.append("[").append(a.id()).append("‌ـ").append(a.title()).append("] "));
        return Request.Response.ok(sb.toString());
    }

    // ---------- POST /articles (#57) ----------
    public Request.Response createArticle(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();             // 401
        if (!auth.can(u.get(), Roles.Perm.ARTICLES_WRITE))
            return Request.Response.forbidden();                        // 403

        var v = new Validator()
            .field("title", Validator.required(), Validator.min(3), Validator.max(80))
            .field("body", Validator.required(), Validator.min(10));
        Request.Response err = v.validateOrFail(req.body());
        if (err != null) return err;                                   // 422

        Cms.Article saved = articles.save(new Cms.Article(0, req.input("title"),
            Cms.slugify(req.input("title")), req.input("body"),
            u.get().email(), Cms.Status.DRAFT, false), 0, false);
        logger.audit("article.created", "#" + saved.id() + " «" + saved.title() + "» نویسنده=" + u.get().name());
        return Request.Response.created("{\"id\":" + saved.id() + ",\"status\":\"draft\"}");
    }

    // ---------- PUT /articles/{id} — Policy نویسنده (#37) ----------
    public Request.Response updateArticle(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        long id = Long.parseLong(req.params().get("id"));
        Optional<Cms.Article> found = articles.find(id);
        if (found.isEmpty()) return json404("مقاله #" + id);
        if (!auth.canEditArticle(u.get(), found.get().authorEmail()))
            return Request.Response.forbidden();                        // 403 — فقط نویسنده یا ادمین

        String newTitle = req.input("title");
        Cms.Article updated = found.get().withTitle(newTitle, Cms.slugify(newTitle));
        articles.save(updated, updated.id(), true);
        logger.audit("article.updated", "#" + id + " → «" + newTitle + "» توسط " + u.get().name());
        return Request.Response.ok("{\"id\":" + id + ",\"title\":\"" + newTitle + "\"}");
    }

    // ---------- POST /articles/{id}/publish (#70) ----------
    public Request.Response publishArticle(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        if (!Cms.publishableBy(u.get().role())) return Request.Response.forbidden();
        long id = Long.parseLong(req.params().get("id"));
        Optional<Cms.Article> found = articles.find(id);
        if (found.isEmpty()) return json404("مقاله #" + id);
        if (!auth.canEditArticle(u.get(), found.get().authorEmail()))
            return Request.Response.forbidden();

        Cms.Article published = found.get().published();
        articles.save(published, published.id(), true);
        events.dispatch(new EventBus.Event("article.published",
            Map.of("id", published.id(), "title", published.title(), "author", u.get().name())));
        queue.push("notify.subscribers", Map.of("to", "subscribers@site", "article", published.title()));
        logger.audit("article.published", "#" + id + " «" + published.title() + "»");
        return Request.Response.ok("{\"id\":" + id + ",\"status\":\"published\"}");
    }

    // ---------- DELETE /articles/{id} — Soft Delete (#147) + Policy ----------
    public Request.Response deleteArticle(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        long id = Long.parseLong(req.params().get("id"));
        Optional<Cms.Article> found = articles.find(id);
        if (found.isEmpty()) return json404("مقاله #" + id);
        if (!auth.canEditArticle(u.get(), found.get().authorEmail()))
            return Request.Response.forbidden();

        articles.softDelete(id);
        logger.audit("article.softDeleted", "#" + id + " «" + found.get().title() + "» توسط " + u.get().name());
        return Request.Response.ok("{\"deleted\":" + id + "}");
    }

    // ---------- POST /articles/{id}/comments (#60) ----------
    public Request.Response addComment(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        long id = Long.parseLong(req.params().get("id"));
        if (articles.find(id).isEmpty()) return json404("مقاله #" + id);

        var v = new Validator().field("text", Validator.required(), Validator.min(3));
        Request.Response err = v.validateOrFail(req.body());
        if (err != null) return err;

        Cms.Comment saved = comments.save(new Cms.Comment(0, id, u.get().email(),
            req.input("text"), Cms.CommentStatus.PENDING, false), 0, false);
        return Request.Response.created("{\"comment\":" + saved.id() + ",\"status\":\"pending\"}");
    }

    // ---------- PATCH /comments/{id}/moderate — فقط ADMIN (#66) ----------
    public Request.Response moderateComment(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        if (!auth.can(u.get(), Roles.Perm.COMMENTS_MODERATE))
            return Request.Response.forbidden();                        // 403

        long id = Long.parseLong(req.params().get("id"));
        Optional<Cms.Comment> found = comments.find(id);
        if (found.isEmpty()) return json404("دیدگاه #" + id);

        String decision = req.input("decision");
        if (!"approve".equals(decision) && !"reject".equals(decision)) {
            Map<String, Object> err = new LinkedHashMap<>();
            return Request.Response.unprocessable(
                "{\"errors\":{\"decision\":[\"فقط approve یا reject\"]}}");   // 422
        }
        Cms.Comment moderated = found.get()
            .moderated("approve".equals(decision) ? Cms.CommentStatus.APPROVED : Cms.CommentStatus.REJECTED);
        comments.save(moderated, moderated.id(), true);
        logger.audit("comment.moderated", "#" + id + " → " + moderated.status() + " توسط " + u.get().name());
        events.dispatch(new EventBus.Event("comment.moderated",
            Map.of("id", id, "status", moderated.status().toString())));
        return Request.Response.ok("{\"id\":" + id + ",\"status\":\"" + moderated.status() + "\"}");
    }

    // ---------- POST /articles/{id}/like (#61) ----------
    public Request.Response likeArticle(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        long id = Long.parseLong(req.params().get("id"));
        if (articles.find(id).isEmpty()) return json404("مقاله #" + id);

        String key = Cms.likeKey(id, u.get().email());
        boolean already = likes.all().stream()
            .anyMatch(l -> Cms.likeKey(l.articleId(), l.userEmail()).equals(key));
        if (already)
            return Request.Response.json(409, "{\"error\":\"قبلاً لایک کرده‌اید\"}");

        likes.save(new Cms.Like(0, id, u.get().email()), 0, false);
        events.dispatch(new EventBus.Event("article.liked",
            Map.of("id", id, "by", u.get().name())));
        return Request.Response.created("{\"liked\":" + id + "}");
    }

    // ---------- GET /admin/dashboard — فقط ADMIN ----------
    public Request.Response dashboard(Request req) {
        Optional<AuthService.User> u = requireUser(req.token());
        if (u.isEmpty()) return Request.Response.noAuth();
        if (!auth.can(u.get(), Roles.Perm.DASHBOARD_VIEW))
            return Request.Response.forbidden();

        Map<String, Object> stats = new LinkedHashMap<>();
        stats.put("users", auth.all().size());
        stats.put("articles", articles.count());
        stats.put("comments", comments.count());
        stats.put("likes", likes.count());
        StringBuilder sb = new StringBuilder("داشبورد مدیریت: ");
        stats.forEach((k, val) -> sb.append(k).append("=").append(val).append(" "));
        return Request.Response.ok(sb.toString());
    }
}
