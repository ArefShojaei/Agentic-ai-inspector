// درس ۱۹: std::optional و std::variant (C++17)
// ================================================
// optional<T>  : «ممکن است مقدار باشد یا نباشد» — جایگزین بهتر به null/کد خطا
// variant<A,B> : «یکی از چند نوع» — type-safe union؛ مثل Result<T, E>
// همراه با std::visit برای dispatch روی نوع فعلی.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_19 examples/19_optional_variant.cpp && /tmp/ex_19

#include <iostream>
#include <optional>
#include <string>
#include <variant>
#include <vector>
#include <map>

// ---- optional به‌جای «مقدار ناقص» ----
std::optional<std::string> findUser(const std::map<std::string, std::string>& db,
                                    const std::string& name) {
    auto it = db.find(name);
    if (it != db.end()) return it->second;   // مقدار
    return std::nullopt;                      // نبودِ مقدار
}

// ---- variant به‌عنوان Result<T, E> ----
struct Success { int value; };
struct Failure { std::string reason; int code; };

using ParseResult = std::variant<Success, Failure>;

ParseResult parseAge(const std::string& input) {
    try {
        int age = std::stoi(input);
        if (age < 0 || age > 150) return Failure{"سن خارج از محدوده", 422};
        return Success{age};
    } catch (const std::exception&) {
        return Failure{"ورودی عدد نیست", 422};
    }
}

int main() {
    // ---------- optional ----------
    std::map<std::string, std::string> users{
        {"سارا", "sara@site.com"},
        {"رضا",  "reza@site.com"},
    };

    for (const std::string q : {"سارا", "ناشناس"}) {
        auto email = findUser(users, q);
        if (email.has_value())
            std::cout << q << " → " << *email << "\n";           // * برای دسترسی
        else
            std::cout << q << " → پیدا نشد\n";
    }

    // value_or: مقدار یا پیش‌فرض — خیلی تمیز!
    std::cout << "مقدار یا پیش‌فرض: " << findUser(users, "هیچ‌کس").value_or("-") << "\n";

    // ---------- variant + visit ----------
    std::vector<std::string> inputs = {"25", "abc", "200"};
    for (const auto& in : inputs) {
        ParseResult result = parseAge(in);
        std::visit([](const auto& r) {
            using T = std::decay_t<decltype(r)>;
            if constexpr (std::is_same_v<T, Success>)
                std::cout << "موفق: سن=" << r.value << "\n";
            else
                std::cout << "خطا (" << r.code << "): " << r.reason << "\n";
        }, result);
    }

    // شمارش نوع فعلی variant
    std::variant<int, double, std::string> v = std::string("متن");
    std::cout << "اندیس نوع فعلی variant: " << v.index() << "\n";
    v = 42;
    std::cout << "بعد از انتساب int: " << std::get<int>(v)
              << " (اندیس " << v.index() << ")\n";

    return 0;
}
