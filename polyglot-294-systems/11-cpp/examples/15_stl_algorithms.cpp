// درس ۱۵: STL — کانتینرها و الگوریتم‌ها (sort, find, transform, accumulate)
// ==========================================================================
// STL = کانتینر (vector, map, set) + الگوریتم (sort, find_if, transform,
// accumulate, count_if) + iterator. با ترکیبشان، بیشتر کارها بدون حلقه دستی حل می‌شود.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_15 examples/15_stl_algorithms.cpp && /tmp/ex_15

#include <iostream>
#include <vector>
#include <string>
#include <map>
#include <set>
#include <algorithm>
#include <numeric>     // accumulate
#include <functional>  // std::back_inserter? در <iterator>

struct Article {
    std::string title;
    int likes;
};

int main() {
    std::vector<int> nums = {42, 7, 19, 3, 88, 7, 25};

    // ---- sort: مرتب‌سازی (نزولی با lambda مقایسه) ----
    std::sort(nums.begin(), nums.end());
    std::cout << "صعودی: ";
    for (int n : nums) std::cout << n << " ";
    std::cout << "\n";

    std::sort(nums.begin(), nums.end(), std::greater<int>());   // نزولی
    std::cout << "نزولی: ";
    for (int n : nums) std::cout << n << " ";
    std::cout << "\n";

    // ---- find / count_if ----
    auto it = std::find(nums.begin(), nums.end(), 19);
    if (it != nums.end())
        std::cout << "۱۹ در اندیس " << (it - nums.begin()) << " است\n";

    long sevens = std::count(nums.begin(), nums.end(), 7);
    std::cout << "تعداد ۷: " << sevens << "\n";

    // ---- accumulate: تجمیع ----
    int total = std::accumulate(nums.begin(), nums.end(), 0);
    std::cout << "مجموع: " << total << "\n";

    // ---- transform: تبدیل عنصر به عنصر ----
    std::vector<int> doubled;
    doubled.reserve(nums.size());
    std::transform(nums.begin(), nums.end(), std::back_inserter(doubled),
                   [](int n) { return n * 2; });
    std::cout << "دوبرابر: ";
    for (int n : doubled) std::cout << n << " ";
    std::cout << "\n";

    // ---- sort روی اشیا با کلید دلخواه ----
    std::vector<Article> articles = {
        {"آموزش C++",  12},
        {"معماری نرم‌افزار", 45},
        {"الگوهای طراحی", 30},
    };
    std::sort(articles.begin(), articles.end(),
              [](const Article& a, const Article& b) { return a.likes > b.likes; });
    std::cout << "مقالات بر اساس like:\n";
    for (const auto& a : articles)
        std::cout << "  " << a.title << " (" << a.likes << ")\n";

    // ---- map: دیکشنری مرتب ----
    std::map<std::string, int> ages{{"سارا", 30}, {"رضا", 25}};
    ages["مینا"] = 28;
    ages["رضا"] = 26;                    // به‌روزرسانی
    for (const auto& [name, age] : ages)  // structured bindings (C++17)
        std::cout << name << ": " << age << "\n";
    std::cout << "رضا موجود؟ " << (ages.count("رضا") ? "بله" : "نه") << "\n";

    // ---- set: مجموعه یکتا و مرتب ----
    std::set<std::string> tags{"cpp", "stl", "cpp", "modern"};
    std::cout << "تگ‌های یکتا: " << tags.size() << " (cpp فقط یک بار)\n";

    // ---- remove/erase idiom ----
    std::vector<int> data{1, 2, 3, 4, 5, 6};
    data.erase(std::remove_if(data.begin(), data.end(),
                              [](int n) { return n % 2 == 0; }),
               data.end());
    std::cout << "فرد‌ها: ";
    for (int n : data) std::cout << n << " ";
    std::cout << "\n";

    return 0;
}
