// http.hpp — Router (#1) + Middleware Pipeline (#5)
// ====================================================
// مسیریابی با پارامتر مسیر (مثل /articles/{id}) و pipeline از middleware ها.
// Middleware ها «پیازی» دور handler پیچیده می‌شوند: request به داخل، response به بیرون.
#pragma once

#include <functional>
#include <map>
#include <string>
#include <vector>

#include "auth.hpp"
#include "core.hpp"

namespace minifw {

// ---- Router (#1) ----
class Router {
public:
    using Handler = std::function<Response(const Request&)>;

private:
    struct Route {
        std::string method;
        std::vector<std::string> pattern;   // توکن‌های مسیر
        Handler handler;
    };
    std::vector<Route> routes_;

    static std::vector<std::string> splitPath(const std::string& path) {
        std::vector<std::string> tokens;
        std::string cur;
        for (char ch : path) {
            if (ch == '/') { if (!cur.empty()) tokens.push_back(cur); cur.clear(); }
            else cur += ch;
        }
        if (!cur.empty()) tokens.push_back(cur);
        return tokens;
    }

public:
    Router& add(const std::string& method, const std::string& pattern, Handler h) {
        routes_.push_back({method, splitPath(pattern), std::move(h)});
        return *this;
    }

    // تطبیق متد + مسیر با پشتیبانی {param}؛ نتیجه: handler + params پرشده
    // نکته: بدون تطبیق هم‌زمانِ متد و مسیر اگر مسیر باشد ولی متد نه → 405 معنا داریم؛
    // اینجا برای سادگی 404 برمی‌گردانیم (در پروژه واقعی: 405 Method Not Allowed).
    bool match(const std::string& method, const std::string& path,
               Handler& out, Request& req) const {
        auto tokens = splitPath(path);
        for (const auto& route : routes_) {
            if (route.method != method) continue;
            if (route.pattern.size() != tokens.size()) continue;

            std::map<std::string, std::string> params;
            bool matched = true;
            for (size_t i = 0; i < tokens.size(); ++i) {
                const std::string& p = route.pattern[i];
                if (p.size() >= 3 && p.front() == '{' && p.back() == '}')
                    params[p.substr(1, p.size() - 2)] = tokens[i];
                else if (p != tokens[i]) { matched = false; break; }
            }
            if (matched) {
                req.params = params;
                out = route.handler;
                return true;
            }
        }
        return false;
    }
};

// ---- Middleware Pipeline (#5) ----
using Core = std::function<Response(const Request&)>;
using Middleware = std::function<Response(const Request&, const Core&)>;

class Pipeline {
    std::vector<Middleware> stack_;

public:
    void use(Middleware mw) { stack_.push_back(std::move(mw)); }

    Core wrap(Core core) const {
        Core handler = std::move(core);
        for (auto it = stack_.rbegin(); it != stack_.rend(); ++it) {
            handler = [mw = *it, inner = std::move(handler)]
                      (const Request& req) -> Response {
                return mw(req, inner);
            };
        }
        return handler;
    }
};

// ---- Middleware های آماده ----

// لاگ هر درخواست (متد، مسیر، وضعیت پاسخ)
inline Middleware loggingMiddleware(const Logger& logger) {
    return [&logger](const Request& req, const Core& next) -> Response {
        logger.info("→ " + req.method + " " + req.path);
        Response res = next(req);
        logger.info("← " + std::to_string(res.code) + " (" + req.method + " " + req.path + ")");
        return res;
    };
}

// احراز هویت: پر کردن req.username از توکن (توکن نامعتبر → 401)
inline Middleware authMiddleware(const AuthService& auth, const Logger& logger) {
    return [&auth, &logger](const Request& req, const Core& next) -> Response {
        if (req.token.empty()) {
            // مسیرهای عمومی (مثل /login) بدون توکن ادامه می‌یابند
            Response res = next(req);
            return res;
        }
        auto user = auth.authenticate(req.token);
        if (!user) {
            logger.audit("توکن نامعتبر در " + req.path);
            return Response::error(status::UNAUTHORIZED, "401: توکن نامعتبر یا منقضی است");
        }
        Request authed = req;
        authed.username = user->username;
        return next(authed);
    };
}

// محدودیت نرخ (#39): فقط روی مسیرهای حساس (login/register) — بیش از maxHits در پنجره → 429
inline Middleware rateLimitMiddleware(RateLimiter& limiter, long& clockMs) {
    return [&limiter, &clockMs](const Request& req, const Core& next) -> Response {
        bool sensitive = req.path == "/login" || req.path == "/register";
        std::string key = (req.token.empty() ? "anon" : req.token) + "@" + req.path;
        if (sensitive && !limiter.allow(key, clockMs))
            return Response::error(status::TOO_MANY_REQUESTS,
                                   "429: تعداد درخواست‌ها زیاد است، بعداً تلاش کنید");
        return next(req);
    };
}

} // namespace minifw
