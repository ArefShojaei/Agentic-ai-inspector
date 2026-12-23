// ch04_rvo.cpp — فصل ۴: RVO/NRVO — برگرداندن container بزرگ بدون کپی
// Compile: g++ -Wall -Wextra -std=c++20 -O2 ch04_rvo.cpp -o ch04b

#include <chrono>
#include <iostream>
#include <string>
#include <vector>

// ساختار کمکی برای شمارش کپی‌ها و moveها
struct Tracer {
    static inline int copies = 0;   // C++17: inline static member
    static inline int moves  = 0;
    Tracer() = default;
    Tracer(const Tracer&) { ++copies; }
    Tracer(Tracer&&) noexcept { ++moves; }
    Tracer& operator=(const Tracer& t) { ++copies; return *this; }
    Tracer& operator=(Tracer&& t) noexcept { ++moves; return *this; }
};

// NRVO: متغیر نام‌دار برمی‌گردد — کامپایلر خودِ v را به بیرون منتقل می‌کند
std::vector<Tracer> makeVec(std::size_t n) {
    std::vector<Tracer> v;
    v.reserve(n);
    for (std::size_t i = 0; i < n; ++i) v.emplace_back();
    return v;                        // نه کپی، نه move — خود v «منتقل» می‌شود
}

int main() {
    // --- بخش ۱: اعداد اول تا n — بازگشت یک vector بزرگ ---
    constexpr int N = 200'000;
    std::vector<int> isComposite(N + 1, 0);
    std::vector<int> primes;

    for (int i = 2; i <= N; ++i) {
        if (!isComposite[i]) {
            primes.push_back(i);
            for (long long j = 1LL * i * i; j <= N; j += i) isComposite[j] = 1;
        }
    }
    std::cout << "تعداد اعداد اول تا " << N << ": " << primes.size() << '\n';

    // --- بخش ۲: شمارش کپی با Tracer ---
    Tracer::copies = 0; Tracer::moves = 0;
    auto vec = makeVec(1000);
    std::cout << "بعد از makeVec(1000): size=" << vec.size()
              << " کپی‌ها=" << Tracer::copies
              << " moveها=" << Tracer::moves << '\n';
    // امتحان کنید: با -O2 معمولاً copies=0 و moves=0 (یا فقط reserve) می‌بینید ⇒ RVO فعال

    // --- بخش ۳: move واقعی وقتی NRVO نمی‌تواند ---
    Tracer a, b;
    auto v2 = std::vector<Tracer>{std::move(a), std::move(b)};   // move صریح
    std::cout << "بعد از moveهای صریح: کپی‌ها=" << Tracer::copies
              << " moveها=" << Tracer::moves << '\n';

    return 0;
}
