// درس ۲۲: Middleware System (#5) — ترکیب توابع (Function Composition)
// =====================================================================
// Middleware ها مثل پیاز دور handler را می‌گیرند: request از بیرون به داخل،
// response از داخل به بیرون. با std::function زنجیره می‌سازیم.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_22 examples/22_middleware.cpp && /tmp/ex_22

#include <iostream>
#include <functional>
#include <map>
#include <string>
#include <vector>

struct Request {
    std::string path;
    std::string token;               // شبیه‌سازی هدر Authorization
    std::map<std::string, std::string> headers;  // (نمایشی)
};
struct Response {
    int status = 200;
    std::string body;
};

// core: منطق نهایی مسیر
using Core = std::function<Response(const Request&)>;
// middleware: request + منطق بعدی را می‌گیرد، response برمی‌گرداند
using Middleware = std::function<Response(const Request&, const Core&)>;

// یک middleware جدید از روی «پیش‌فرض» می‌سازیم: next را می‌پوشانیم
Middleware addLogging() {
    return [](const Request& req, const Core& next) -> Response {
        std::cout << "  [middleware] درخواست: " << req.path << "\n";
        Response res = next(req);
        std::cout << "  [middleware] پاسخ: " << res.status << "\n";
        return res;
    };
}

Middleware requireToken() {
    return [](const Request& req, const Core& next) -> Response {
        if (req.token.empty())
            return Response{401, "دسترسی نیاز به توکن دارد"};
        return next(req);
    };
}

Middleware addHeader(const std::string& key, const std::string& value) {
    return [key, value](const Request& req, const Core& next) -> Response {
        Response res = next(req);
        std::cout << "  [middleware] افزودن هدر " << key << "\n";
        return res;
    };
}

// ترکیب middleware ها: [m1, m2, m3] → m1(m2(m3(core)))
// از راست (core) شروع و هر middleware را دورش می‌پیچیم
Core compose(const std::vector<Middleware>& stack, Core core) {
    Core handler = std::move(core);
    for (auto it = stack.rbegin(); it != stack.rend(); ++it) {
        handler = [mw = *it, inner = std::move(handler)]
                  (const Request& req) -> Response {
            return mw(req, inner);
        };
    }
    return handler;
}

int main() {
    std::vector<Middleware> stack;
    stack.push_back(addLogging());           // لایه ۱: همیشه اجرا می‌شود
    stack.push_back(requireToken());         // لایه ۲: جلوی بدون‌توکن را می‌گیرد
    stack.push_back(addHeader("X-App", "minifw"));  // لایه ۳

    Core core = [](const Request& req) -> Response {
        return Response{200, "محتوای محافظت‌شده برای " + req.path};
    };

    Core pipeline = compose(stack, std::move(core));

    std::cout << "--- درخواست با توکن ---\n";
    Request okReq{"/dashboard", "valid-token", {}};
    Response r1 = pipeline(okReq);
    std::cout << "نتیجه: " << r1.status << " — " << r1.body << "\n\n";

    std::cout << "--- درخواست بدون توکن (pipeline می‌ایستد) ---\n";
    Request badReq{"/dashboard", "", {}};
    Response r2 = pipeline(badReq);
    std::cout << "نتیجه: " << r2.status << " — " << r2.body << "\n";

    return 0;
}
