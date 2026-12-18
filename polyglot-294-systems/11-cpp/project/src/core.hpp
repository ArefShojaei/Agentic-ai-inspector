// core.hpp — مدل‌های پایه: Request, Response, Status ها و helper های HTTP
// ============================================================================
#pragma once

#include <functional>
#include <map>
#include <stdexcept>
#include <string>
#include <vector>

namespace minifw {

// ---- Status های HTTP (فقط موارد لازم این CMS) ----
namespace status {
    constexpr int OK              = 200;
    constexpr int CREATED         = 201;
    constexpr int BAD_REQUEST      = 400;
    constexpr int UNAUTHORIZED    = 401;
    constexpr int FORBIDDEN        = 403;
    constexpr int NOT_FOUND        = 404;
    constexpr int CONFLICT         = 409;
    constexpr int UNPROCESSABLE    = 422;
    constexpr int TOO_MANY_REQUESTS = 429;
    constexpr int INTERNAL_ERROR   = 500;
} // namespace status

// ---- Request (#3) ----
struct Request {
    std::string method;                 // GET / POST / ...
    std::string path;                   // /articles/12
    std::map<std::string, std::string> params;      // پارامترهای مسیر {id}
    std::map<std::string, std::string> headers;     // هدرها (شبیه‌سازی)
    std::map<std::string, std::string> body;        // فیلدهای فرم/JSON شبیه‌سازی‌شده
    std::string token;                  // توکن نشست (از هدر Authorization)

    // «کاربر احراز هویت‌شده» توسط middleware پر می‌شود
    std::string username;               // خالی = مهمان
};

// ---- Response (#4) ----
struct Response {
    int code = status::OK;
    std::string body;

    static Response json(int c, const std::string& text) {
        return Response{c, text};
    }
    static Response ok(const std::string& text)    { return json(status::OK, text); }
    static Response created(const std::string& t)  { return json(status::CREATED, t); }
    static Response error(int c, const std::string& t) { return json(c, t); }
};

// ---- Exception System (#15): سلسله‌مراتب خطا → کد HTTP ----
class HttpError : public std::runtime_error {
public:
    int code;
    HttpError(int c, const std::string& msg) : std::runtime_error(msg), code(c) {}
};

class ValidationError : public HttpError {   // → 422
public:
    explicit ValidationError(const std::string& msg)
        : HttpError(status::UNPROCESSABLE, msg) {}
};
class AuthError : public HttpError {       // → 401
public:
    explicit AuthError(const std::string& msg)
        : HttpError(status::UNAUTHORIZED, msg) {}
};
class ForbiddenError : public HttpError {  // → 403
public:
    explicit ForbiddenError(const std::string& msg)
        : HttpError(status::FORBIDDEN, msg) {}
};
class NotFoundError : public HttpError {   // → 404
public:
    explicit NotFoundError(const std::string& msg)
        : HttpError(status::NOT_FOUND, msg) {}
};

// ---- Slug (#72): ساخت slug امن از عنوان فارسی/انگلیسی ----
std::string makeSlug(const std::string& title);

// ---- Pagination (#138) ----
struct Paginated {
    std::vector<std::string> items;
    int page;
    int perPage;
    int total;
    int totalPages;
};

Paginated paginate(const std::vector<std::string>& all, int page, int perPage);

} // namespace minifw
