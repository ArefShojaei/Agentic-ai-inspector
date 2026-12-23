// ch10_algorithms.cpp — فصل ۱۰: الگوریتم‌های STL + string_view + erase_if
// Compile: g++ -Wall -Wextra -std=c++20 ch10_algorithms.cpp -o ch10b

#include <algorithm>
#include <iostream>
#include <numeric>
#include <string>
#include <string_view>
#include <vector>

struct Student {
    std::string name;
    int score;
};

void printAll(std::string_view title, const std::vector<int>& v) {
    std::cout << title << ": ";
    for (int x : v) std::cout << x << ' ';
    std::cout << '\n';
}

int main() {
    std::vector<int> v{5, 2, 9, 1, 7, 9, 3};

    // --- sort با comparator سفارشی (lambda): نزولی ---
    std::sort(v.begin(), v.end(), [](int a, int b) { return a > b; });
    printAll("sort desc", v);

    // --- accumulate / count_if / any_of ---
    int total = std::accumulate(v.begin(), v.end(), 0);
    auto nines = std::count_if(v.begin(), v.end(), [](int x) { return x == 9; });
    bool hasEven = std::any_of(v.begin(), v.end(), [](int x) { return x % 2 == 0; });
    std::cout << "total=" << total << " نُه‌ها=" << nines
              << " زوج‌دار=" << std::boolalpha << hasEven << '\n';

    // --- min_element / max_element / clamp ---
    auto [mn, mx] = std::minmax_element(v.begin(), v.end());
    std::cout << "min=" << *mn << " max=" << *mx << " clamp(9,0,5)=" << std::clamp(9, 0, 5) << '\n';

    // --- remove-erase: کلاسیک و مدرن ---
    std::erase_if(v, [](int x) { return x > 5; });        // C++20 — تمیزترین
    printAll("after erase_if(x>5)", v);

    // --- transform: map روی داده (خروجی در vector دیگر) ---
    std::vector<int> squared;
    squared.reserve(v.size());
    std::transform(v.begin(), v.end(), std::back_inserter(squared),
                   [](int x) { return x * x; });
    printAll("squared", squared);

    // --- sort اشیاء بر اساس فیلد ---
    std::vector<Student> students{{"sara", 18}, {"nima", 15}, {"roya", 19}};
    std::sort(students.begin(), students.end(),
              [](const Student& a, const Student& b) { return a.score > b.score; });
    for (const auto& s : students) std::cout << s.name << ':' << s.score << ' ';
    std::cout << "← به‌ترتیب نمره\n";

    // --- string_view: پارامترِ فقط-خواندنیِ بدون کپی ---
    printAll("string_view test", {1, 2, 3});
    std::string_view sv = "سلام دنیا";
    std::cout << "sv substr: " << sv.substr(0, 5) << " (بدون ساخت string جدید)\n";

    return 0;
}
