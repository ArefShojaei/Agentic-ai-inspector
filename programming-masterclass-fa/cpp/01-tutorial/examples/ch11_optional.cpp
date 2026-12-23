// ch11_optional.cpp — فصل ۱۱: optional / variant — خطای قابل‌پیش‌بینی بدون exception
// Compile: g++ -Wall -Wextra -std=c++20 ch11_optional.cpp -o ch11b

#include <iostream>
#include <optional>
#include <string>
#include <string_view>
#include <typeinfo>
#include <variant>
#include <vector>

// optional: «مقدار یا هیچ» — فراخواننده را به بررسی وادار می‌کند
std::optional<int> findIndex(const std::vector<int>& v, int target) {
    for (std::size_t i = 0; i < v.size(); ++i)
        if (v[i] == target) return static_cast<int>(i);
    return std::nullopt;                       // «نبود» — صریح و type-safe
}

// variant: union امنِ tagged — در هر لحظه یکی از این حالت‌ها
using JsonValue = std::variant<std::nullptr_t, bool, int, double, std::string>;

int main() {
    std::vector<int> v{4, 8, 15, 16, 23, 42};

    // --- استفادهٔ درست از optional ---
    if (auto idx = findIndex(v, 16)) {
        std::cout << "16 در ایندکس " << *idx << " است\n";   // * برای دسترسی
    }
    if (auto idx = findIndex(v, 99)) { std::cout << "پیدا شد\n"; }
    else { std::cout << "99 در لیست نیست\n"; }

    // value_or: مقدار جایگزین وقتی خالی است
    std::cout << "value_or: " << findIndex(v, 7).value_or(-1) << '\n';

    // has_value / value() — value() روی خالی exception می‌دهد
    auto r = findIndex(v, 8);
    std::cout << "has_value=" << r.has_value() << " value=" << r.value() << '\n';

    // --- variant: مثل JSON ---
    JsonValue a = 42;                 // اینجا: int
    JsonValue b = std::string{"hello"};
    JsonValue c = 3.14;

    // active alternative را می‌پرسیم
    std::cout << "a index=" << a.index() << " (int)\n";

    // get_if: pointer به نوع فعلی (یا null)
    if (auto p = std::get_if<int>(&a)) std::cout << "a = " << *p << '\n';

    // visit: dispatch بر اساس نوع فعلی (visitor با generic lambda)
    for (const JsonValue& jv : {a, b, c}) {
        std::visit([](const auto& x) {
            std::cout << "  مقدار: " << x << " (type: " << typeid(x).name() << ")\n";
        }, jv);
    }

    // variant در مقابل void* / union خام: type-safe و بدون UB
    return 0;
}
