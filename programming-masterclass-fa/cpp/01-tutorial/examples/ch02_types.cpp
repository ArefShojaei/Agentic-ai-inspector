// ch02_types.cpp — فصل ۲: انواع، narrowing، const/constexpr
// Compile: g++ -Wall -Wextra -std=c++20 ch02_types.cpp -o ch02

#include <cstdint>
#include <iostream>

// تابع constexpr: در زمان کامپایل قابل ارزیابی است
constexpr int factorial(int n) { return n <= 1 ? 1 : n * factorial(n - 1); }

int main() {
    // --- انواع بنیادی ---
    int         a   = 42;                 // عدد صحیح عمومی
    std::int64_t big = 9'000'000'000LL;   // عدد بزرگ با سایز تضمین‌شده
    double      d   = 3.14159;            // اعشاری — تقریباً همیشه double
    bool        ok  = true;

    // --- uniform initialization و narrowing ---
    int  safe{42};        // OK
    // int bug{3.14};     // ERROR: narrowing — این خط را از کامنت خارج کنید تا ارور را ببینید!
    // int bug2{big};     // ERROR: narrowing از int64 به int

    int old_style(3.99);  // ⚠️ بی‌صدار 3 می‌شود — دام کلاسیک، بدون {} کامپایلر جلویش را نمی‌گیرد
    std::cout << "old_style = " << old_style << " (بی‌صدا قطع شد!)\n";

    // --- const و constexpr ---
    const int runtimeConst = static_cast<int>(d * 10);  // ثابتِ زمان اجرا
    constexpr int k = 10 * 20;                          // ثابتِ زمان کامپایل
    constexpr int f6 = factorial(6);                    // 720 در زمان کامپایل محاسبه می‌شود
    int arr[k]{};        // constexpr در اندازهٔ آرایه مجاز است

    std::cout << "safe=" << safe << " runtimeConst=" << runtimeConst
              << " k=" << k << " f6=" << f6
              << " arr bytes=" << sizeof arr << '\n';

    std::cout << "sizeof(int)=" << sizeof(int)
              << " sizeof(double)=" << sizeof(double)
              << " sizeof(bool)=" << sizeof(bool) << '\n';

    // static_assert: بررسی کامپایل‌زمان — اگر غلط باشد اصلاً بیلد نمی‌شود
    static_assert(f6 == 720, "factorial(6) باید 720 باشد");
    static_assert(sizeof(std::int64_t) == 8, "int64_t باید ۸ بایت باشد");

    std::cout << "همهٔ static_assertها پاس شدند.\n";
    (void)ok; (void)a;
    return 0;
}
