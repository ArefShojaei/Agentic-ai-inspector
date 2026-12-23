// ch03_lambda.cpp — فصل ۳: lambda به‌تفصیل — capture، mutable، generic
// Compile: g++ -Wall -Wextra -std=c++20 ch03_lambda.cpp -o ch03b

#include <algorithm>
#include <functional>
#include <iostream>
#include <string>
#include <vector>

int main() {
    // --- ۱. lambda ساده: نوع برگشتی استنباط می‌شود ---
    auto add = [](int a, int b) { return a + b; };
    std::cout << "add(2,3) = " << add(2, 3) << '\n';

    // --- ۲. capture به‌صورت value و reference ---
    int factor = 3;
    auto byVal = [factor](int x) { return x * factor; };    // کپی داخل closure
    auto byRef = [&factor](int x) { return x * factor; };   // متغیر بیرونی را می‌بیند

    factor = 10;
    std::cout << "byVal(5) = " << byVal(5) << " (کپیِ قدیمی)\n";   // 15
    std::cout << "byRef(5) = " << byRef(5) << " (مقدار جدید)\n";   // 50

    // --- ۳. mutable + init-capture: شمارندهٔ stateful ---
    auto counter = [count = 0]() mutable { return ++count; };   // count داخل closure
    std::cout << counter() << ' ' << counter() << ' ' << counter() << '\n';   // 1 2 3

    // --- ۴. capture-by-move (init-capture): مالکیت string به lambda منتقل می‌شود ---
    auto greeting = [msg = std::string{"سلام از دل closure"}]() { std::cout << msg << '\n'; };
    greeting();

    // --- ۵. generic lambda (auto param از C++14) ---
    auto printAny = [](const auto& v) { std::cout << v << '\n'; };
    printAny(42); printAny("متن"); printAny(3.14);

    // --- ۶. lambda با STL ---
    std::vector<int> v{5, 2, 9, 1, 7, 3};

    std::sort(v.begin(), v.end(), std::greater{});            // نزولی
    std::cout << "sort desc: ";
    for (int x : v) std::cout << x << ' ';
    std::cout << '\n';

    auto it = std::find_if(v.begin(), v.end(), [](int x) { return x % 2 == 0; });
    if (it != v.end()) std::cout << "اولین زوج: " << *it << '\n';

    // --- ۷. std::function: box عمومی برای هر callable (کمی هزینه دارد) ---
    std::function<int(int)> f = [](int x) { return x * x; };
    std::cout << "f(9) = " << f(9) << '\n';

    // --- ۸. تبدیل lambda بی‌حالت به function pointer (برای APIهای C) ---
    int (*fp)(int, int) = [](int a, int b) { return a + b; }; // capture-less ⇒ OK
    std::cout << "fp(4,6) = " << fp(4, 6) << '\n';

    return 0;
}
