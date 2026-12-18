// درس ۲۰: Routing System (#1) — Router با پارامتر مسیر و std::function handlers
// ================================================================================
// اولین سیستم فایل زمینه: مسیر متد+مسیر را به handler نگاشت می‌کنیم.
// پارامتر مسیر مثل /articles/{id} را استخراج می‌کنیم (بدون regex؛ با token matching).
// در پروژه این دقیقاً همان کلاس Router با پشتیبانی کامل است.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_20 examples/20_router.cpp && /tmp/ex_20

#include <iostream>
#include <functional>
#include <map>
#include <string>
#include <sstream>
#include <vector>

// درخواست ساده‌شده
struct Request {
    std::string method;
    std::string path;
    std::map<std::string, std::string> params;   // پارامترهای مسیر
};
struct Response {
    int status = 200;
    std::string body;
};

using Handler = std::function<Response(const Request&)>;

// تقسیم مسیر به توکن‌ها
std::vector<std::string> splitPath(const std::string& path) {
    std::vector<std::string> tokens;
    std::stringstream ss(path);
    std::string tok;
    while (std::getline(ss, tok, '/'))
        if (!tok.empty()) tokens.push_back(tok);
    return tokens;
}

class Router {
    // ثبت: method → (pattern توکن‌ها, handler)
    struct Route {
        std::string method;
        std::vector<std::string> pattern;
        Handler handler;
    };
    std::vector<Route> routes;

public:
    void add(const std::string& method, const std::string& pattern, Handler h) {
        routes.push_back({method, splitPath(pattern), std::move(h)});
    }

    Response dispatch(const std::string& method, const std::string& path) {
        auto tokens = splitPath(path);
        for (const auto& route : routes) {
            if (route.method != method || route.pattern.size() != tokens.size())
                continue;
            Request req{method, path, {}};
            bool matched = true;
            for (size_t i = 0; i < tokens.size(); ++i) {
                const std::string& p = route.pattern[i];
                if (!p.empty() && p[0] == '{' && p.back() == '}')
                    req.params[p.substr(1, p.size() - 2)] = tokens[i];   // {name} → پارامتر
                else if (p != tokens[i]) { matched = false; break; }
            }
            if (matched) return route.handler(req);
        }
        return {404, "مسیر پیدا نشد: " + path};
    }
};

int main() {
    Router router;

    router.add("GET", "/",
        [](const Request&) { return Response{200, "صفحه اصلی"}; });

    router.add("GET", "/articles/{id}",
        [](const Request& r) {
            return Response{200, "نمایش مقاله شماره " + r.params.at("id")};
        });

    router.add("POST", "/articles",
        [](const Request&) { return Response{201, "مقاله ساخته شد"}; });

    router.add("DELETE", "/articles/{id}/comments/{cid}",
        [](const Request& r) {
            return Response{200, "حذف کامنت " + r.params.at("cid")
                                 + " از مقاله " + r.params.at("id")};
        });

    // اجرای چند درخواست
    std::vector<std::pair<std::string, std::string>> tests = {
        {"GET",    "/"},
        {"GET",    "/articles/42"},
        {"POST",   "/articles"},
        {"DELETE", "/articles/42/comments/7"},
        {"GET",    "/unknown"},           // 404
        {"PUT",    "/articles/42"},       // 404 (متد ثبت نشده)
    };
    for (const auto& [m, p] : tests) {
        Response res = router.dispatch(m, p);
        std::cout << m << " " << p << " → " << res.status << ": " << res.body << "\n";
    }

    return 0;
}
