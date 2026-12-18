// درس ۵: شرط‌ها و حلقه‌ها (شرط و کنترل جریان)
// ==============================================
// if/else if/else، حلقه for کلاسیک، range-based for (ویژگی مدرن C++11)،
// while و do-while، break/continue و switch.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_05 examples/05_conditionals_loops.cpp && /tmp/ex_05

#include <iostream>
#include <vector>
#include <string>

int main() {
    int score = 75;

    // شرط‌ها
    if (score >= 90) {
        std::cout << "نمره: عالی\n";
    } else if (score >= 70) {
        std::cout << "نمره: خوب\n";
    } else {
        std::cout << "نمره: نیاز به تلاش\n";
    }

    // حلقه for کلاسیک
    for (int i = 1; i <= 5; ++i) {
        std::cout << "i = " << i << "\n";
    }

    // range-based for — خواناترین راه پیمایش کانتینرها (C++11)
    std::vector<std::string> fruits = {"سیب", "موز", "گیلاس"};
    for (const auto& fruit : fruits) {   // const& برای جلوگیری از کپی
        std::cout << "- " << fruit << "\n";
    }

    // while
    int n = 3;
    while (n > 0) {
        std::cout << "شمارش معکوس: " << n-- << "\n";
    }

    // do-while: حداقل یک بار اجرا می‌شود
    int k = 0;
    do { ++k; } while (false);
    std::cout << "do-while یک بار اجرا شد: k=" << k << "\n";

    // break و continue
    for (int i = 1; i <= 10; ++i) {
        if (i % 2 == 0) continue;   // زوج‌ها را رد کن
        if (i > 7) break;            // بعد از ۷ تمام کن
        std::cout << "فرد: " << i << "\n";
    }

    // switch — برای حالت‌های گسسته
    int day = 6;
    switch (day) {
        case 5:
        case 6:
            std::cout << "آخر هفته!\n";
            break;                    // break را فراموش نکنید!
        default:
            std::cout << "روز کاری\n";
            break;
    }

    return 0;
}
