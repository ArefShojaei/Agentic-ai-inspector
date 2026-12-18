// auth.hpp — Authentication (#21-24)، Token (#25)، Role (#35)، Permission (#36)، Policy (#37)
// ===================================================================================
// register/login با token نشست، نقش‌ها با enum class، مجوزها به‌صورت مجموعه،
// و Policy بررسی «این کاربر اجازه‌ی این عمل روی این منبع را دارد؟»
#pragma once

#include <map>
#include <optional>
#include <set>
#include <string>

#include "core.hpp"

namespace minifw {

// ---- Role (#35): enum class — type-safe ----
enum class Role { Writer, Admin };

inline std::string roleName(Role r) {
    return r == Role::Admin ? "admin" : "writer";
}

// ---- Permission (#36): مجموعه مجوزهای هر نقش ----
inline const std::set<std::string>& permissionsOf(Role r) {
    static const std::set<std::string> writerPerms{
        "articles.view", "articles.create", "articles.update.own",
        "comments.create", "likes.give",
    };
    static const std::set<std::string> adminPerms{
        "articles.view", "articles.create", "articles.update", "articles.delete",
        "comments.moderate", "admin.dashboard", "users.view",
    };
    return r == Role::Admin ? adminPerms : writerPerms;
}

inline bool hasPermission(Role r, const std::string& perm) {
    const auto& perms = permissionsOf(r);
    return perms.find(perm) != perms.end();
}

// ---- کاربر ----
struct User {
    std::string username;
    std::string password;      // در دمو «هش» شبیه‌سازی می‌شود (base64 ساده)
    Role role;
};

// ---- سرویس احراز هویت ----
class AuthService {
    std::map<std::string, User> users_;
    std::map<std::string, std::string> tokenToUser_;   // token → username
    long tokenCounter_ = 0;

    // شبیه‌سازی hash: جابه‌جایی بایت‌ها (فقط برای دمو؛ در واقعیت: bcrypt/argon2)
    static std::string hashPassword(const std::string& pw) {
        std::string out;
        for (size_t i = 0; i < pw.size(); ++i)
            out += static_cast<char>(pw[i] ^ 0x5A);
        return "h$" + out;
    }

public:
    // register (#21) — نام تکراری → Conflict
    User registerUser(const std::string& username, const std::string& password,
                      Role role) {
        if (users_.count(username))
            throw HttpError(status::CONFLICT, "نام کاربری قبلاً ثبت شده: " + username);
        User u{username, hashPassword(password), role};
        users_.emplace(username, u);
        return u;
    }

    // login (#22): بررسی هش → توکن
    std::string login(const std::string& username, const std::string& password) {
        auto it = users_.find(username);
        if (it == users_.end() || it->second.password != hashPassword(password))
            throw AuthError("نام کاربری یا رمز عبور اشتباه است");
        std::string token = "sess-" + std::to_string(++tokenCounter_);
        tokenToUser_[token] = username;
        return token;
    }

    // احراز هویت با توکن (#23): توکن → کاربر
    std::optional<User> authenticate(const std::string& token) const {
        auto it = tokenToUser_.find(token);
        if (it == tokenToUser_.end()) return std::nullopt;
        return users_.at(it->second);
    }

    const std::map<std::string, User>& users() const { return users_; }
};

// ---- RateLimiter (#39): پنجره زمانی ساده ----
class RateLimiter {
    std::map<std::string, int> hits_;        // client → تعداد
    std::map<std::string, long> windowStart_;
    long windowMs_;
    int maxHits_;
public:
    RateLimiter(int maxHits = 5, long windowMs = 10000)
        : windowMs_(windowMs), maxHits_(maxHits) {}

    bool allow(const std::string& client, long nowMs) {
        auto it = windowStart_.find(client);
        if (it == windowStart_.end() || nowMs - it->second >= windowMs_) {
            windowStart_[client] = nowMs;
            hits_[client] = 0;
        }
        return ++hits_[client] <= maxHits_;
    }
};

} // namespace minifw
