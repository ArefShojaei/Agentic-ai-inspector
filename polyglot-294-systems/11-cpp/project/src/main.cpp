// main.cpp — دموی کامل CMS روی مینی‌فریم‌ورک minifw
// =====================================================
// سناریو: register → login → ساخت مقاله → ویرایش/حذف با Policy →
//         نظر → تایید (فقط admin) → پسند → dashboard (فقط admin) →
//         صف با retry → جدول لاگ درخواست‌ها + audit trail + سیستم‌های فعال.
// خروجی این فایل در project/demo-output.txt ذخیره می‌شود.
#include <iostream>
#include <string>
#include <vector>

#include "app.hpp"

using namespace minifw;

struct Req {
    std::string method, path, token;
    std::map<std::string, std::string> body;
};

// ساخت Request و گرفتن پاسخ از App — خروجی را جمع و چاپ می‌کنیم
struct Call {
    std::string method, path;
    int status;
    std::string summary;
    long ms;
};

std::string firstLine(const std::string& body) {
    auto pos = body.find('\n');
    std::string line = (pos == std::string::npos) ? body : body.substr(0, pos);
    return line;
}

int main() {
    App app;

    std::cout << "╔════════════════════════════════════════════════════════╗\n";
    std::cout << "║        minifw — دموی مینی‌فریم‌ورک C++17                 ║\n";
    std::cout << "╚════════════════════════════════════════════════════════╝\n\n";

    std::vector<Call> calls;
    auto call = [&](const std::string& method, const std::string& path,
                    const std::string& token,
                    const std::map<std::string, std::string>& body,
                    const std::string& note = "") {
        Request req{method, path, {}, {}, body, token, ""};
        auto start = std::chrono::steady_clock::now();
        Response res = app.handle(req);
        auto ms = std::chrono::duration_cast<std::chrono::milliseconds>(
                      std::chrono::steady_clock::now() - start).count();

        calls.push_back({method, path, res.code, firstLine(res.body), ms});

        std::cout << (note.empty() ? "" : "-- " + note + " --\n");
        std::cout << ">> " << method << " " << path << "\n";
        std::cout << res.body << "\n";
        return res;
    };

    // ===== 1) ثبت‌نام و ورود =====
    call("POST", "/register", "", {{"username", "sara"}, {"password", "secret123"}},
          "ثبت‌نام نویسنده");
    call("POST", "/register", "", {{"username", "reza"}, {"password", "admin12345"}, {"role", "admin"}},
          "ثبت‌نام مدیر");
    call("POST", "/register", "", {{"username", "sara"}, {"password", "xxxxxxx"}},
          "ثبت‌نام تکراری → 409");

    std::string saraToken = "sess-1";    // ترتیب توکن‌ها قطعی است
    std::string rezaToken = "sess-2";
    call("POST", "/login", "", {{"username", "sara"}, {"password", "secret123"}},
          "ورود نویسنده");
    call("POST", "/login", "", {{"username", "reza"}, {"password", "admin12345"}},
          "ورود مدیر");
    call("POST", "/login", "", {{"username", "sara"}, {"password", "wrong!!!"}},
          "ورود با رمز غلط → 401");

    // ===== 2) Validation → 422 =====
    call("POST", "/articles", saraToken, {{"title", "AB"}, {"body", "short"}},
          "عنوان/متن کوتاه → 422");

    // ===== 3) مقالات =====
    call("POST", "/articles", saraToken,
         {{"title", "Mastering Cpp 17"}, {"body", "A deep dive into modern C++ features."}},
          "ساخت مقاله ۱ (sara)");
    call("POST", "/articles", saraToken,
         {{"title", "Building Mini Frameworks"}, {"body", "Routing, middleware, DI in practice."}},
          "ساخت مقاله ۲ (sara)");
    call("POST", "/articles", saraToken,
         {{"title", "Smart Pointers in Depth"}, {"body", "unique vs shared vs weak pointers."}},
          "ساخت مقاله ۳ (sara)");
    call("POST", "/articles", saraToken,
         {{"title", "RAII Patterns"}, {"body", "Resource management done right in C++."}},
          "ساخت مقاله ۴ (sara)");

    call("GET", "/articles", "", {{"page", "1"}, {"published", "false"}},
         "لیست همه مقالات (صفحه ۱)");
    call("GET", "/articles", "", {{"page", "2"}, {"published", "false"}}, "صفحه ۲ — همه");

    // ویرایش: نویسنده خودش OK
    call("PUT", "/articles/1", saraToken,
         {{"published", "true"}, {"title", "Mastering Cpp 17 v2"}},
          "ویرایش مقاله خودش (sara) → 200");
    // ویرایش مقاله دیگر → 403
    call("PUT", "/articles/2", "bad-token",
         {{"title", "X"}}, "توکن نامعتبر → 401");

    // ===== 4) نظرات و مدیریت =====
    call("POST", "/articles/1/comments", saraToken,
         {{"text", "Great article, thanks!"}}, "ثبت نظر ۱");
    call("POST", "/articles/1/comments", saraToken,
         {{"text", "Can you cover templates next?"}}, "ثبت نظر ۲");
    call("POST", "/articles/999/comments", saraToken, {{"text", "hello world xyz"}},
          "نظر روی مقاله ناموجود → 404");

    call("PATCH", "/comments/1/moderate", saraToken, {{"approve", "true"}},
          "تایید نظر توسط نویسنده → 403");
    call("PATCH", "/comments/1/moderate", rezaToken, {{"approve", "true"}},
          "تایید نظر توسط مدیر → 200");
    call("PATCH", "/comments/2/moderate", rezaToken, {{"approve", "false"}},
          "رد نظر توسط مدیر → 200");

    // ===== 5) پسند =====
    call("POST", "/articles/1/like", "", {}, "پسند بدون لاگین → 401");
    call("POST", "/articles/1/like", saraToken, {}, "پسند مقاله ۱");
    call("POST", "/articles/2/like", rezaToken, {}, "پسند مقاله ۲");

    // ===== 6) داشبورد =====
    call("GET", "/admin/dashboard", saraToken, {}, "داشبورد توسط نویسنده → 403");
    call("GET", "/admin/dashboard", rezaToken, {}, "داشبورد توسط مدیر → 200");

    // ===== 7) حذف با Policy =====
    call("DELETE", "/articles/3", rezaToken, {}, "حذف توسط مدیر → 200");
    call("DELETE", "/articles/999", rezaToken, {}, "حذف مقاله ناموجود → 404");

    // ===== 8) 404 و RateLimit =====
    call("GET", "/no/such/route", "", {}, "مسیر ناشناخته → 404");
    // ۶ تلاش پشت‌سرهم /login به‌عنوان ناشناس → پنجم به بعد 429 (سقف: ۵ در ۱۰ ثانیه)
    for (int i = 1; i <= 6; ++i) {
        Request req{"POST", "/login", {}, {}, {{"username", "brute"}, {"password", "guess!!"}}, "", ""};
        Response res = app.handle(req);
        calls.push_back({"POST", "/login (rate-test " + std::to_string(i) + ")",
                         res.code, firstLine(res.body), 0});
        std::cout << ">> تست نرخ " << i << " → " << res.code
                  << (res.code == 429 ? " (محافظت brute-force فعال شد)\n" : "\n");
    }

    // ===== 9) صف با Retry =====
    std::cout << "\n== پردازش صف (job ها با retry) ==\n";
    int tries = 0;
    app.queue().push("email:welcome",
                     [&tries]() { return ++tries >= 3; });   // در تلاش ۳ موفق
    app.queue().push("image:resize", []() { return true; });
    app.queue().processAll();
    std::cout << "صف پردازش شد (job «email:welcome» در تلاش سوم موفق شد).\n";

    // ===== 10) جدول لاگ درخواست‌ها =====
    std::cout << "\n== جدول لاگ درخواست‌ها ==\n";
    std::cout << "┌───────┬────────────────────────────────────┬──────┬────────┐\n";
    std::cout << "│ متد   │ مسیر                                │ کد   │ زمان   │\n";
    std::cout << "├───────┼────────────────────────────────────┼──────┼────────┤\n";
    for (const auto& c : calls) {
        std::string m = c.method, p = c.path;
        if (p.size() > 36) p = p.substr(0, 33) + "...";
        std::string msStr = std::to_string(c.ms) + "ms";
        auto pad = [](const std::string& s, size_t width) {
            return s + std::string(s.size() < width ? width - s.size() : 0, ' ');
        };
        std::cout << "│ " << pad(m, 6) << "│ " << pad(p, 36)
                  << "│ " << pad(std::to_string(c.status), 5)
                  << "│ " << pad(msStr, 6) << "│\n";
    }
    std::cout << "└───────┴────────────────────────────────────┴──────┴────────┘\n";

    // ===== 11) Audit trail =====
    std::cout << "\n== رویدادهای امنیتی (audit trail) ==\n";
    for (const auto& e : app.logger().auditTrail())
        std::cout << "  • " << e << "\n";

    // ===== 12) سیستم‌های فعال =====
    std::cout << "\n== سیستم‌های فعال در minifw ==\n";
    std::cout << "  Routing#1 · Request#3 · Response#4 · Middleware#5 · Controller#6\n";
    std::cout << "  Container#7 · DI#8 · Event#11-13 · Exception#15 · Audit#17-18\n";
    std::cout << "  Auth#21-25 · Role#35 · Permission#36 · Policy#37 · RateLimiter#39\n";
    std::cout << "  Slug#72 · Article#57 · Comment#60 · Like#61 · Moderation#66\n";
    std::cout << "  Validation#134 · Repository#128 · Pagination#138 · SoftDelete#147\n";
    std::cout << "  Queue#169 · Job#170 · Retry#174 · Logger\n";
    std::cout << "\nپایان دمو — minifw (C++17, فقط stdlib)\n";
    return 0;
}
