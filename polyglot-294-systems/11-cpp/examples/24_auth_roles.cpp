// درس ۲۴: Authentication و Role-Based Access (#21, #35, #36)
// ============================================================
// احراز هویت (誰؟) و مجوزدهی (چه مجازی؟) دو چیز متفاوت‌اند:
//   Authentication: این درخواست متعلق به چه کسی است؟ (توکن → کاربر)
//   Authorization/Role/Permission: این کاربر اجازه‌ی این کار را دارد؟
// enum class برای نقش‌ها: type-safe و بدون تطابق تصادفی با int.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_24 examples/24_auth_roles.cpp && /tmp/ex_24

#include <iostream>
#include <map>
#include <optional>
#include <set>
#include <string>

// enum class: مقادیر در scope خودشان؛ تبدیل ضمنی به int ندارد (ایمن!)
enum class Role { Guest, Writer, Admin };

std::string roleName(Role r) {
    switch (r) {
        case Role::Guest:  return "مهمان";
        case Role::Writer: return "نویسنده";
        case Role::Admin:  return "مدیر";
    }
    return "?";
}

// Permission ها به‌صورت رشته — جدول permissions هر نقش
const std::map<Role, std::set<std::string>> PERMISSIONS = {
    {Role::Guest,  {"articles.view"}},
    {Role::Writer, {"articles.view", "articles.create", "articles.update.own"}},
    {Role::Admin,  {"articles.view", "articles.create", "articles.update",
                    "articles.delete", "comments.moderate", "admin.dashboard"}},
};

class User {
public:
    std::string username;
    Role role;
    User(const std::string& u, Role r) : username(u), role(r) {}
};

// ---- سرویس احراز هویت: توکن → کاربر (در پروژه با هش واقعی است) ----
class AuthService {
    std::map<std::string, std::string> tokenToUser_;   // token → username
    std::map<std::string, User> users_;
    long counter = 0;

public:
    void registerUser(const std::string& name, Role role) {
        users_.emplace(name, User(name, role));
    }

    // login موفق → توکن؛ ناموفق → nullopt
    std::optional<std::string> login(const std::string& username) {
        if (users_.find(username) == users_.end()) return std::nullopt;
        std::string token = "tok-" + std::to_string(++counter);
        tokenToUser_[token] = username;
        return token;
    }

    // توکن → کاربر
    std::optional<User> authenticate(const std::string& token) const {
        auto it = tokenToUser_.find(token);
        if (it == tokenToUser_.end()) return std::nullopt;
        return users_.at(it->second);
    }
};

// ---- Authorization ----
bool hasPermission(const User& user, const std::string& permission) {
    const auto& perms = PERMISSIONS.at(user.role);
    return perms.find(permission) != perms.end();
}

// شبیه‌سازی «درخواست محافظت‌شده» — سه حالت 401/403/200
void attempt(AuthService& auth, const std::optional<std::string>& token,
             const std::string& permission) {
    if (!token) { std::cout << "401: ابتدا وارد شوید\n"; return; }
    auto user = auth.authenticate(*token);
    if (!user) { std::cout << "401: توکن نامعتبر\n"; return; }
    if (!hasPermission(*user, permission)) {
        std::cout << "403: نقش «" << roleName(user->role)
                  << "» مجوز «" << permission << "» ندارد\n"; return;
    }
    std::cout << "200: " << user->username << " («" << roleName(user->role)
              << "») انجام داد: " << permission << "\n";
}

int main() {
    AuthService auth;
    auth.registerUser("سارا", Role::Writer);
    auth.registerUser("رضا",  Role::Admin);

    auto saraToken = auth.login("سارا");
    auto rezaToken = auth.login("رضا");

    attempt(auth, std::nullopt, "articles.view");       // 401
    attempt(auth, std::string("tok-fake"), "articles.view"); // 401
    attempt(auth, saraToken, "articles.create");        // 200
    attempt(auth, saraToken, "comments.moderate");      // 403
    attempt(auth, rezaToken, "comments.moderate");      // 200
    attempt(auth, rezaToken, "admin.dashboard");        // 200

    return 0;
}
