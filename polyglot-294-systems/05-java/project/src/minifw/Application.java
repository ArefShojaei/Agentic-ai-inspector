// ---------------- Application (Lifecycle #14) + Exception Handler (#15) ----------------
// هسته‌ی اپ: بوت Container، ثبت سرویس‌ها، مسیرها، middleware و اجرای درخواست

package minifw;

import java.util.ArrayList;
import java.util.List;
import java.util.Map;

public class Application {
    private final Container container = new Container();
    private final Router router = new Router();
    private final Middleware middleware = new Middleware();
    private final Logger logger;
    private final List<Request.Response> responses = new ArrayList<>();  // برای گزارش دمو

    public Application(StringBuilder sink) {
        this.logger = new Logger(sink);
        bootstrap();
    }

    /** ثبت سرویس‌ها در Container (#7) — Service Provider (#18) */
    private void bootstrap() {
        // Repositoryهای درون‌حافظه‌ای (#128) — مستقیم (کلید Class در runtime پاک‌سازی می‌شود)
        Repository<Cms.Article> articles = new Repository<>(Cms.Article::asDeleted);
        Repository<Cms.Comment> comments = new Repository<>(Cms.Comment::asDeleted);
        Repository<Cms.Like> likes = new Repository<>(l -> l);   // Like حذف نرم ندارد
        container.instance(Logger.class, logger);
        container.singleton(EventBus.class, () -> new EventBus(container.resolve(Logger.class)));
        container.singleton(JobQueue.class, () -> new JobQueue(container.resolve(Logger.class)));
        container.singleton(AuthService.class, () -> new AuthService(container.resolve(Logger.class)));
        container.singleton(Config.class, () -> new Config().loadEnv("env.txt"));
        // ۶۰ درخواست در ۱۰ دقیقه — سخت‌گیرانه ولی برای دموی تک‌IP کافی
        container.singleton(RateLimiter.class, () -> new RateLimiter(60, 600_000));

        container.singleton(Controllers.class, () -> new Controllers(
            container.resolve(AuthService.class),
            articles, comments, likes,
            container.resolve(EventBus.class),
            container.resolve(JobQueue.class),
            container.resolve(Logger.class)));

        registerMiddleware();
        registerRoutes();
        registerEvents();
        registerJobs();
    }

    /** Middleware (#5): Logger → RateLimiter */
    private void registerMiddleware() {
        RateLimiter limiter = container.resolve(RateLimiter.class);
        middleware.use(next -> req -> {
            long start = System.nanoTime();
            Request.Response res = next.handle(req);
            long ms = (System.nanoTime() - start) / 1_000_000;
            logger.info("http: " + req.method() + " " + req.path() + " → " + res.status()
                + " (" + ms + "ms)");
            return res;
        });
        middleware.use(next -> req -> {
            if (!limiter.allow(req.clientIp()))
                return Request.Response.tooMany();                    // 429
            return next.handle(req);
        });
    }

    /** Routing (#1): نقشه‌ی مسیرهای CMS */
    private void registerRoutes() {
        Controllers c = container.resolve(Controllers.class);
        router.post("/register",                     c::register);
        router.post("/login",                        c::login);
        router.post("/logout",                       c::logout);
        router.get("/articles",                      c::listArticles);
        router.post("/articles",                     c::createArticle);
        router.put("/articles/{id}",                 c::updateArticle);
        router.post("/articles/{id}/publish",        c::publishArticle);
        router.delete("/articles/{id}",               c::deleteArticle);
        router.post("/articles/{id}/comments",       c::addComment);
        router.patch("/comments/{id}/moderate",       c::moderateComment);
        router.post("/articles/{id}/like",           c::likeArticle);
        router.get("/admin/dashboard",               c::dashboard);
    }

    /** Event listeners (#13) — کارهای جانبیِ رویدادها */
    private void registerEvents() {
        EventBus bus = container.resolve(EventBus.class);
        JobQueue queue = container.resolve(JobQueue.class);
        Logger log = container.resolve(Logger.class);

        bus.on("user.registered", e -> {
            queue.push("email.welcome", Map.of("to", e.payload().get("email")));
        });
        bus.on("article.published", e -> {
            log.audit("feed.updated", "RSS برای «" + e.payload().get("title") + "» بروزرسانی شد");
        });
        bus.on("comment.moderated", e -> {
            log.audit("moderation.log", "وضعیت دیدگاه #" + e.payload().get("id") + " = " + e.payload().get("status"));
        });
        bus.on("article.liked", e -> {
            log.audit("like.received", "مقاله #" + e.payload().get("id") + " لایک شد توسط " + e.payload().get("by"));
        });
    }

    /** Job handlers (#170) — شبیه‌سازی سرویس‌های خارجی */
    private void registerJobs() {
        JobQueue queue = container.resolve(JobQueue.class);
        queue.register("email.welcome", 2, 3, job -> {
            // شبیه‌سازی ارسال ایمیل — همیشه موفق
        });
        queue.register("notify.subscribers", 5, 2, job -> {
            // سرویس بیرونی ناپایدار — در تلاش اول همیشه خطا می‌دهد تا Retry#174 نمایش داده شود
            if (job.attempts() == 0) {
                throw new RuntimeException("سرویس اطلاع‌رسانی موقتاً در دسترس نیست");
            }
        });
        queue.register("email.digest", 8, 2, job -> { /* شبیه‌سازی digest */ });
    }

    /** Exception Handler (#15) + dispatch درخواست (Lifecycle #14) */
    public Request.Response handle(Request req) {
        try {
            // جدا کردن query string: /articles?page=2 → /articles + پارامترها
            String pathOnly = req.path();
            if (pathOnly.contains("?")) {
                String qs = pathOnly.substring(pathOnly.indexOf('?') + 1);
                pathOnly = pathOnly.substring(0, pathOnly.indexOf('?'));
                for (String pair : qs.split("&")) {
                    int eq = pair.indexOf('=');
                    if (eq > 0) req.setParam(pair.substring(0, eq), pair.substring(eq + 1));
                }
            }
            Router.Match match = router.match(req.method(), pathOnly);
            if (match == null) {
                return Request.Response.notFound("مسیر «" + req.path() + "» پیدا نشد");   // 404
            }
            match.params().forEach(req::setParam);
            Middleware.Endpoint controller = match.handler()::handle;
            return middleware.pipeline(controller).handle(req);
        } catch (Exception e) {
            logger.audit("exception", e.getClass().getSimpleName() + ": " + e.getMessage());
            return Request.Response.json(500, "{\"error\":\"خطای داخلی سرور\"}");
        }
    }

    /** ثبت پاسخ برای گزارش انتهای دمو */
    public Request.Response handleAndLog(Request req) {
        Request.Response res = handle(req);
        responses.add(res);
        return res;
    }

    public List<Request.Response> responses() { return responses; }
    public Container container() { return container; }
    public Logger logger() { return logger; }
    public Router router() { return router; }
}
