// ch11_errors.cpp — فصل ۱۱: exception، noexcept، سطح‌های safety
// Compile: g++ -Wall -Wextra -std=c++20 ch11_errors.cpp -o ch11

#include <iostream>
#include <stdexcept>
#include <string>
#include <vector>

double divide(double a, double b) {
    if (b == 0) throw std::invalid_argument("تقسیم بر صفر");   // logic_error خانواده
    return a / b;
}

// تابع no-throw: هرگز exception نمی‌پراند — promise در امضا (و مبنای vector)
void safeSwap(int& a, int& b) noexcept {
    int t = a; a = b; b = t;
}

// strong guarantee با copy-and-swap: یا کامل موفق یا rollback
class Temperature {
public:
    explicit Temperature(double c) : c_{c} {}

    void setRange(double lo, double hi) {
        if (lo > hi) throw std::invalid_argument("بازهٔ نامعتبر");
        double oldLo = lo_, oldHi = hi_;       // snapshot
        lo_ = lo; hi_ = hi;                    // تغییر
        try {
            validate();
        } catch (...) {
            lo_ = oldLo; hi_ = oldHi;          // rollback
            throw;                              // re-throw
        }
    }
    void validate() const {
        if (c_ < lo_ || c_ > hi_)
            throw std::runtime_error("دما بیرون از بازه است");
    }
    double celsius() const { return c_; }
private:
    double c_, lo_ = -100.0, hi_ = 100.0;
};

int main() {
    // --- try/catch با const reference (نه by-value که slicing می‌کند) ---
    try {
        std::cout << divide(10, 2) << '\n';
        std::cout << divide(1, 0) << '\n';
    } catch (const std::invalid_argument& e) {
        std::cerr << "خطای آرگومان: " << e.what() << '\n';
    }

    // --- exception در ctor: RAII تضمین می‌کند منبعی leak نمی‌کند ---
    try {
        std::vector<int> big;
        big.resize(std::size_t(-1) / 2);       // bad_alloc (length_error در عمل)
    } catch (const std::exception& e) {        // پدرِ همهٔ exceptionهای استاندارد
        std::cerr << "خطای استاندارد: " << e.what() << '\n';
    }

    // --- noexcept: عهد با کامپایلر ---
    int x = 1, y = 2;
    static_assert(noexcept(safeSwap(x, y)));   // کامپایل‌زمان: بررسیِ عهد (unevaluated)
    std::cout << "safeSwap is noexcept: " << std::boolalpha
              << noexcept(safeSwap(x, y)) << '\n';
    safeSwap(x, y);

    // --- strong guarantee ---
    Temperature t{25};
    try { t.setRange(10, 0); }                 // بازهٔ خراب → exception + rollback
    catch (const std::invalid_argument& e) { std::cerr << e.what() << '\n'; }
    t.setRange(0, 50);                          // موفق
    std::cout << "دما: " << t.celsius() << " در بازهٔ سالم\n";
    return 0;
}
