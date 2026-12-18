// درس ۱۴: Template ها — Generic Programming
// ===========================================
// template «تایپ را پارامتر می‌کند»: یک بار می‌نویسیم، برای هر نوعی کار می‌کند.
// پایه‌ی کل STL (vector، map، sort و...) همین است.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_14 examples/14_templates.cpp && /tmp/ex_14

#include <iostream>
#include <string>
#include <vector>

// تابع template
template <typename T>
T maxValue(const T& a, const T& b) {
    return (a > b) ? a : b;
}

// با دو پارامتر نوع
template <typename A, typename B>
void printPair(const A& first, const B& second) {
    std::cout << "(" << first << " , " << second << ")\n";
}

// کلاس template: یک Stack عمومی (مثل کاری که std::stack می‌کند)
template <typename T, size_t Capacity = 100>
class Stack {
    T items[Capacity];
    size_t count = 0;
public:
    bool push(const T& v) {
        if (count >= Capacity) return false;
        items[count++] = v;
        return true;
    }
    bool pop(T& out) {
        if (count == 0) return false;
        out = items[--count];
        return true;
    }
    bool empty() const { return count == 0; }
    size_t size() const { return count; }
};

// T «پارامتر نوع» است و مقدار Capacity هم «پارامتر مقدار در زمان کامپایل»
// (non-type template parameter) — همان‌طور که در کلاس Stack دیدید.

// تابع template با مفهوم «قید» ساده: فقط برای انواع با + قابل استفاده
template <typename T>
auto sum(const std::vector<T>& v) {
    T total{};
    for (const auto& x : v) total = total + x;
    return total;
}

int main() {
    // تابع template با انواع مختلف — کامپایلر نسخه int و double و string می‌سازد
    std::cout << "max(3, 7)         = " << maxValue(3, 7) << "\n";
    std::cout << "max(2.5, 1.5)     = " << maxValue(2.5, 1.5) << "\n";
    std::cout << "max(سلام, دوز)   = " << maxValue(std::string("سلام"), std::string("دوز")) << "\n";

    printPair("سن", 30);
    printPair(3.14, std::string("عدد پی"));

    // کلاس template
    Stack<int, 10> nums;
    for (int i = 1; i <= 5; ++i) nums.push(i * i);

    int v;
    while (nums.pop(v)) std::cout << "pop: " << v << "\n";

    Stack<std::string, 3> words;
    words.push("کلاس");
    words.push("template");
    std::cout << "اندازه stack رشته‌ها: " << words.size() << "\n";

    // sum روی vector های مختلف
    std::vector<int>    vi{1, 2, 3, 4};
    std::vector<double> vd{1.5, 2.5};
    std::cout << "sum(int)    = " << sum(vi) << "\n";
    std::cout << "sum(double) = " << sum(vd) << "\n";

    return 0;
}
