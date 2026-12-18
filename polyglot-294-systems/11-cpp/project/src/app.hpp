// app.hpp — اپلیکیشن: Composition Root (سیمی‌کشی همه اجزا با Container)
// =======================================================================
// کلاس App همه سرویس‌ها را می‌سازد، در Container ثبت می‌کند (#7/#8)، مسیرها را
// به کنترلرهای virtual وصل می‌کند (#6 Controller) و درخواست‌ها را از pipeline
// عبور می‌دهد. کلاس مجرد ControllerBase نشان می‌دهد چطور polymorphism واقعی
// در پروژه استفاده می‌شود.
#pragma once

#include <memory>
#include <string>
#include <vector>

#include "cms.hpp"
#include "container.hpp"
#include "http.hpp"
#include "logger.hpp"
#include "repository.hpp"

namespace minifw {

// ---- Controller مجرد (#6): هر کنترلر «یک مجموعه مسیر» را نصب می‌کند ----
class ControllerBase {
public:
    virtual ~ControllerBase() = default;
    virtual void registerRoutes(Router& router) = 0;
    virtual std::string name() const = 0;
};

// ---- AuthController: register / login ----
class AuthController : public ControllerBase {
    AuthService& auth_;
    const Logger& logger_;

public:
    AuthController(AuthService& auth, const Logger& logger)
        : auth_(auth), logger_(logger) {}

    std::string name() const override { return "AuthController"; }

    void registerRoutes(Router& router) override {
        router.add("POST", "/register",
            [this](const Request& req) -> Response {
                const auto& username = req.body.at("username");
                const auto& password = req.body.at("password");
                Validator v;
                v.field("username", {rules::required(), rules::minLength(3)})
                 .field("password", {rules::required(), rules::minLength(6)})
                 .validate(req.body);                       // → 422 در صورت خطا
                Role role = req.body.count("role") && req.body.at("role") == "admin"
                            ? Role::Admin : Role::Writer;
                User u = auth_.registerUser(username, password, role);
                logger_.audit("ثبت‌نام کاربر: " + u.username + " (" + roleName(u.role) + ")");
                return Response::created("201: کاربر «" + u.username + "» با نقش "
                                         + roleName(u.role) + " ساخته شد");
            });

        router.add("POST", "/login",
            [this](const Request& req) -> Response {
                auto it = req.body.find("username");
                auto pit = req.body.find("password");
                if (it == req.body.end() || pit == req.body.end())
                    throw ValidationError("[username] و [password] الزامی است");
                std::string token = auth_.login(it->second, pit->second);
                logger_.audit("ورود موفق: " + it->second);
                return Response::ok("200: توکن نشست: " + token);
            });
    }
};

// ---- ArticleController: CRUD مقاله + like + dashboard ----
class ArticleController : public ControllerBase {
    CmsService& cms_;
    AuthService& auth_;

    // «کاربر جاری» را از توکن می‌گیرد؛ نبود → 401
    User requireUser(const Request& req) const {
        if (req.username.empty())
            throw AuthError("401: برای این عمل باید وارد شوید");
        auto u = auth_.authenticate(req.token);
        if (!u) throw AuthError("401: توکن نامعتبر");
        return *u;
    }

public:
    ArticleController(CmsService& cms, AuthService& auth)
        : cms_(cms), auth_(auth) {}

    std::string name() const override { return "ArticleController"; }

    void registerRoutes(Router& router) override {
        router.add("GET", "/articles",
            [this](const Request& req) -> Response {
                bool pubOnly = req.body.count("published") == 0
                               || req.body.at("published") != "false";
                auto list = cms_.listArticles(pubOnly);
                // Pagination #138
                int page = 1;
                if (req.body.count("page")) page = std::stoi(req.body.at("page"));
                std::vector<std::string> lines;
                for (const auto& a : list)
                    lines.push_back("#" + std::to_string(a.id) + " «" + a.title
                                    + "» (نویسنده: " + a.author + "، پسند: "
                                    + std::to_string(a.likes) + ")");
                auto pg = paginate(lines, page, 3);
                std::string out = "200: مقالات (صفحه " + std::to_string(pg.page)
                                + " از " + std::to_string(pg.totalPages) + "):\n";
                for (const auto& l : pg.items) out += "  - " + l + "\n";
                return Response::ok(out);
            });

        router.add("POST", "/articles",
            [this](const Request& req) -> Response {
                User user = requireUser(req);
                const auto& title = req.body.at("title");
                const auto& body  = req.body.at("body");
                Validator v;
                v.field("title", {rules::required(), rules::minLength(3)})
                 .field("body",  {rules::required(), rules::minLength(10)})
                 .validate(req.body);
                Article a = cms_.createArticle(title, body, user.username);
                return Response::created("201: مقاله «" + a.title + "» با slug «"
                                         + a.slug + "» ساخته شد (id=" + std::to_string(a.id) + ")");
            });

        router.add("PUT", "/articles/{id}",
            [this](const Request& req) -> Response {
                User user = requireUser(req);
                int id = std::stoi(req.params.at("id"));
                cms_.updateArticle(user, id, req.body);
                return Response::ok("200: مقاله " + std::to_string(id)
                                    + " به‌روزرسانی شد");
            });

        router.add("DELETE", "/articles/{id}",
            [this](const Request& req) -> Response {
                User user = requireUser(req);
                int id = std::stoi(req.params.at("id"));
                cms_.deleteArticle(user, id);           // Policy داخلی → 403
                return Response::ok("200: مقاله " + std::to_string(id)
                                    + " حذف (نرم) شد");
            });

        router.add("POST", "/articles/{id}/like",
            [this](const Request& req) -> Response {
                if (req.username.empty())
                    throw AuthError("401: برای پسندیدن باید وارد شوید");
                int id = std::stoi(req.params.at("id"));
                cms_.likeArticle(id);
                return Response::ok("200: مقاله " + std::to_string(id) + " پسندیده شد");
            });

        router.add("POST", "/articles/{id}/comments",
            [this](const Request& req) -> Response {
                if (req.username.empty())
                    throw AuthError("401: برای نظر دادن باید وارد شوید");
                int id = std::stoi(req.params.at("id"));
                Validator v;
                v.field("text", {rules::required(), rules::minLength(3)})
                 .validate(req.body);
                Comment c = cms_.addComment(id, req.username, req.body.at("text"));
                return Response::created("201: نظر #" + std::to_string(c.id)
                                         + " ثبت شد (در انتظار تایید مدیر)");
            });

        router.add("PATCH", "/comments/{id}/moderate",
            [this](const Request& req) -> Response {
                User user = requireUser(req);
                int id = std::stoi(req.params.at("id"));
                bool approve = req.body.count("approve")
                               && req.body.at("approve") == "true";
                cms_.moderateComment(user, id, approve);   // Policy → 403 برای غیر admin
                return Response::ok("200: نظر " + std::to_string(id)
                                    + (approve ? " تایید" : " رد") + " شد");
            });

        router.add("GET", "/admin/dashboard",
            [this](const Request& req) -> Response {
                User user = requireUser(req);
                Policy::ensureCanViewDashboard(user);      // → 403 برای نویسنده
                auto d = cms_.dashboard();
                std::string out = "200: داشبورد مدیریت\n";
                out += "  - مقالات: " + std::to_string(d.articleCount) + "\n";
                out += "  - منتشرشده: " + std::to_string(d.publishedCount) + "\n";
                out += "  - نظرات: " + std::to_string(d.commentCount)
                     + " (در انتظار تایید: " + std::to_string(d.pendingComments) + ")\n";
                out += "  - کل پسندها: " + std::to_string(d.totalLikes) + "\n";
                return Response::ok(out);
            });
    }
};

// ---- App: composition root + اجرای درخواست ----
class App {
    Logger logger_;
    AuthService auth_;
    EventBus bus_;
    JobQueue queue_;
    RateLimiter rateLimiter_;
    long clockMs_ = 0;                       // ساعت شبیه‌سازی‌شده برای RateLimiter

    std::unique_ptr<Repository<Article>> articleRepo_;
    std::unique_ptr<Repository<Comment>> commentRepo_;
    CmsService cms_;

    Router router_;
    Pipeline pipeline_;
    Container container_;
    std::vector<std::unique_ptr<ControllerBase>> controllers_;

    void bootstrap() {
        // ثبت سرویس‌ها در Container (DI #8)
        container_.bind<AuthService>("auth", std::shared_ptr<AuthService>(&auth_, [](AuthService*){}));
        // (سرویس‌های scope دار در عضو کلاس هستند و عمرشان با App است)

        // middleware ها
        pipeline_.use(loggingMiddleware(logger_));
        pipeline_.use(rateLimitMiddleware(rateLimiter_, clockMs_));
        pipeline_.use(authMiddleware(auth_, logger_));

        // رویدادها: هر مقاله‌ی جدید یک job اطلاع‌رسانی به صف می‌فرستد
        bus_.on("article.created", [this](const std::string& slug) {
            queue_.push("notify:new-article",
                        [this, slug]() { return !slug.empty(); });   // همیشه موفق
            logger_.info("رویداد article.created → صف: notify:new-article (" + slug + ")");
        });
        bus_.on("comment.created", [this](const std::string& id) {
            logger_.info("رویداد comment.created → کار بررسی خودکار نظر #" + id);
        });

        // کنترلرها (virtual registration)
        controllers_.push_back(std::make_unique<AuthController>(auth_, logger_));
        controllers_.push_back(std::make_unique<ArticleController>(cms_, auth_));
        for (const auto& c : controllers_) {
            c->registerRoutes(router_);
            logger_.info("کنترلر فعال شد: " + c->name());
        }
    }

public:
    App()
        : rateLimiter_(5, 10000),
          articleRepo_(std::make_unique<InMemoryRepository<Article>>()),
          commentRepo_(std::make_unique<InMemoryRepository<Comment>>()),
          cms_(*articleRepo_, *commentRepo_, bus_, logger_) {
        bootstrap();
    }

    ~App() = default;
    App(const App&) = delete;
    App& operator=(const App&) = delete;

    CmsService& cms() { return cms_; }
    AuthService& auth() { return auth_; }
    JobQueue& queue() { return queue_; }
    EventBus& bus() { return bus_; }
    const Logger& logger() const { return logger_; }
    Container& container() { return container_; }
    Router& router() { return router_; }

    // اجرای یک درخواست از طریق pipeline + router + مدیریت exception (#15)
    Response handle(const Request& req) {
        clockMs_ += 100;   // پیشرفت ساعت شبیه‌سازی‌شده (پنجره ۱۰ ثانیه = ۱۰۰ گام)
        Core core = [this](const Request& r) -> Response {
            Router::Handler handler;
            Request mutableReq = r;
            if (router_.match(r.method, r.path, handler, mutableReq))
                return handler(mutableReq);
            return Response::error(status::NOT_FOUND,
                                   "404: مسیر پیدا نشد: " + r.method + " " + r.path);
        };
        try {
            return pipeline_.wrap(core)(req);
        } catch (const ValidationError& e) {
            return Response::error(status::UNPROCESSABLE, "422: " + std::string(e.what()));
        } catch (const AuthError& e) {
            return Response::error(status::UNAUTHORIZED, "401: " + std::string(e.what()));
        } catch (const ForbiddenError& e) {
            return Response::error(status::FORBIDDEN, "403: " + std::string(e.what()));
        } catch (const NotFoundError& e) {
            return Response::error(status::NOT_FOUND, "404: " + std::string(e.what()));
        } catch (const HttpError& e) {
            return Response::error(e.code, std::to_string(e.code) + ": " + e.what());
        } catch (const std::exception& e) {
            return Response::error(status::INTERNAL_ERROR,
                                   std::string("500: خطای داخلی — ") + e.what());
        }
    }
};

} // namespace minifw
