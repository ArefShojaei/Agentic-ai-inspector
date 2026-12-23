// ch08_vtable.cpp — فصل ۸: هزینهٔ virtual call در برابر فراخوانی مستقیم (micro-bench)
// Compile: g++ -Wall -Wextra -std=c++20 -O2 ch08_vtable.cpp -o ch08b

#include <chrono>
#include <iostream>
#include <memory>
#include <vector>

class Base {
public:
    virtual ~Base() = default;
    virtual int compute(int x) const { return x + 1; }
};

class Derived final : public Base {
public:
    int compute(int x) const override { return x + 2; }   // final ⇒ devirtualization ممکن
};

int main() {
    constexpr int N = 100'000'000;
    std::vector<std::unique_ptr<Base>> vps;
    for (int i = 0; i < 4; ++i) vps.push_back(std::make_unique<Derived>());

    // --- مسیر virtual: در هر تکرار، indirect call از vtable ---
    auto t0 = std::chrono::steady_clock::now();
    long long sum1 = 0;
    for (int i = 0; i < N; ++i) {
        sum1 += vps[i & 3]->compute(i);      // i&3 مانع از تشخیص استاتیک نوع است
    }
    auto t1 = std::chrono::steady_clock::now();

    // --- مسیر مستقیم: بدون indirection، کاملاً inline-able ---
    Derived d;
    auto t2 = std::chrono::steady_clock::now();
    long long sum2 = 0;
    for (int i = 0; i < N; ++i) {
        sum2 += d.compute(i);
    }
    auto t3 = std::chrono::steady_clock::now();

    auto ms = [](auto a, auto b) {
        return std::chrono::duration_cast<std::chrono::milliseconds>(b - a).count();
    };

    std::cout << "virtual path:  " << ms(t0, t1) << " ms (sum=" << sum1 << ")\n";
    std::cout << "direct path:   " << ms(t2, t3) << " ms (sum=" << sum2 << ")\n";
    std::cout << "تفاوت معمولاً ۲ تا ۱۰ برابر است؛ در حلقه‌های داغ مهم، در بقیهٔ کد قابل‌غفلت.\n";
    return 0;
}
