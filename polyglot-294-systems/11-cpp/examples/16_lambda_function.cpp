// درس ۱۶: Lambda و std::function
// ==================================
// lambda یک «تابع بی‌نام» درجا است: [capture](params) { body }
// capture مشخص می‌کند lambda به کدام متغیرهای بیرونی دسترسی داشته باشد.
// std::function هر تابع/lambda با امضای مشخص را در خود نگه می‌دارد —
// پایه‌ی callback، middleware و event handler در پروژه‌های واقعی.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_16 examples/16_lambda_function.cpp && /tmp/ex_16

#include <iostream>
#include <functional>   // std::function
#include <algorithm>    // std::sort
#include <vector>
#include <string>
#include <map>

int main() {
    // شکل‌های مختلف capture
    int a = 10, b = 20;

    auto byValue = [a]              { return a * 2; };        // کپی مقدار a
    auto byRef   = [&b]             { b += 5; return b; };    // دسترسی با مرجع
    auto allCopy = [=]              { return a + b; };        // همه به‌صورت کپی
    auto allRef  = [&]              { return a + b; };        // همه به‌صورت مرجع
    auto mutableVal = [a]() mutable { a += 100; return a; };  // تغییر کپی داخلی

    std::cout << "byValue(): " << byValue() << "\n";
    std::cout << "byRef(): " << byRef() << " — b الان: " << b << "\n";
    std::cout << "allCopy(): " << allCopy() << "\n";
    std::cout << "allRef(): " << allRef() << "\n";
    std::cout << "mutableVal(): " << mutableVal() << " (a اصلی: " << a << ")\n";

    // lambda به‌عنوان پارامتر الگوریتم‌ها
    std::vector<std::string> words = {"C++", "lambda", "modern", "STL"};
    std::sort(words.begin(), words.end(),
              [](const std::string& x, const std::string& y) { return x.size() < y.size(); });
    std::cout << "مرتب بر اساس طول: ";
    for (const auto& w : words) std::cout << w << " ";
    std::cout << "\n";

    // std::function: «جعبه‌ی تابع» با امضای مشخص — مثل هر متغیری ذخیره می‌شود
    std::function<int(int)> op;
    op = [](int x) { return x + 1; };
    std::cout << "op(5) اول: " << op(5) << "\n";
    op = [](int x) { return x * x; };      // تعویض تابع در زمان اجرا
    std::cout << "op(5) دوم: " << op(5) << "\n";

    // کلاسیک‌ترین کاربرد: جدول dispatch با map<string, function>
    std::map<std::string, std::function<int(int, int)>> ops{
        {"+", [](int x, int y) { return x + y; }},
        {"-", [](int x, int y) { return x - y; }},
        {"*", [](int x, int y) { return x * y; }},
    };
    std::cout << "12 + 5 = " << ops["+"](12, 5) << "\n";
    std::cout << "12 - 5 = " << ops["-"](12, 5) << "\n";

    // returning lambda (به‌صورت std::function) — مثل «کارخانه تابع»
    auto makeMultiplier = [](int factor) -> std::function<int(int)> {
        return [factor](int x) { return x * factor; };   // closure!
    };
    auto times3 = makeMultiplier(3);
    auto times10 = makeMultiplier(10);
    std::cout << "closure: times3(4)=" << times3(4)
              << " times10(4)=" << times10(4) << "\n";

    return 0;
}
