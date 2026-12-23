// ch03_control.cpp — فصل ۳: کنترل جریان، if-init، switch، range-for
// Compile: g++ -Wall -Wextra -std=c++20 ch03_control.cpp -o ch03

#include <iostream>
#include <map>
#include <string>
#include <vector>

int main() {
    std::map<std::string, int> stock{{"قهوه", 3}, {"چای", 0}, {"شیر", 12}};

    // --- if با init-statement (C++17): scope متغیر به if محدود می‌شود ---
    if (auto it = stock.find("قهوه"); it != stock.end()) {
        std::cout << "قهوه موجود است: " << it->second << " عدد\n";
    } else {
        std::cout << "قهوه پیدا نشد\n";
    }

    // --- range-based for با structured binding ---
    int total = 0;
    for (const auto& [item, count] : stock) {
        std::cout << "- " << item << ": " << count << '\n';
        total += count;
    }
    std::cout << "مجموع: " << total << '\n';

    // --- switch با enum class: امن و type-safe ---
    enum class Day { Mon, Tue, Wed, Thu, Fri, Sat, Sun };
    auto today = Day::Sat;
    switch (today) {
        case Day::Sat:
        case Day::Sun:
            std::cout << "آخر هفته!\n";
            break;                       // break را فراموش نکنید (fall-through)
        default:
            std::cout << "روز کاری\n";
            break;
    }

    // --- while و do-while ---
    std::vector<int> queue{5, 3, 8};
    while (!queue.empty()) {
        std::cout << "پردازش: " << queue.back() << '\n';
        queue.pop_back();
    }

    // تمرین: با continue فقط موارد زوج از ۱ تا ۱۰ را چاپ کنید
    for (int n = 1; n <= 10; ++n) {
        if (n % 2) continue;             // عدد فرد → رد شو
        std::cout << n << ' ';
    }
    std::cout << '\n';
    return 0;
}
