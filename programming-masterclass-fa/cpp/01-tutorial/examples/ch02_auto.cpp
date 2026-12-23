// ch02_auto.cpp — فصل ۲: auto و انواع فرم‌های آن
// Compile: g++ -Wall -Wextra -std=c++20 ch02_auto.cpp -o ch02b

#include <iostream>
#include <map>
#include <string>
#include <vector>

// auto به‌عنوان نوع برگشتی با trailing return type
auto makeInventory() -> std::map<std::string, std::vector<int>> {
    return {
        {"سیب",   {3, 5, 2}},
        {"موز",   {10}},
        {"پرتقال", {7, 1}},
    };
}

int main() {
    auto i = 42;               // int
    auto d = 3.14;             // double (نه float!)
    auto s = std::string{"hi"};// std::string
    const auto& cs = s;        // const reference — بدون کپی، فقط‌خواندن

    std::cout << i << ' ' << d << ' ' << s << ' ' << cs << '\n';

    // auto و containerهای تودرتو: نجات از تایپ‌های چندخطی
    auto inventory = makeInventory();

    // فرم‌های مختلف auto در range-based for:
    // 1) کپی (برای انواع کوچک)
    for (auto pair_copy : inventory) { (void)pair_copy; }   // فقط برای نمایش؛ کپی حیف است

    // 2) reference بدون const — می‌توان تغییر داد
    inventory["موز"].push_back(4);

    // 3) const reference + structured binding (C++17) — انتخاب پیش‌فرض ما
    for (const auto& [fruit, boxes] : inventory) {
        std::cout << fruit << ": " << boxes.size() << " جعبه";
        if (!boxes.empty()) std::cout << " [اولین=" << boxes.front() << "]";
        std::cout << '\n';
    }

    // auto با decltype: نوعِ عبارتِ موجود
    decltype(s) another = "another string";
    std::cout << another << '\n';

    return 0;
}
