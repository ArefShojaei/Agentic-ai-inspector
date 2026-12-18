// درس ۴: عملگرها (Operators)
// ============================
// عملگرهای ریاضی، مقایسه‌ای، منطقی و بیتی + عملگرهای ترکیبی و افزایشی.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_04 examples/04_operators.cpp && /tmp/ex_04

#include <iostream>

int main() {
    int a = 10, b = 3;

    // عملگرهای ریاضی
    std::cout << "a + b = " << a + b << "\n";
    std::cout << "a - b = " << a - b << "\n";
    std::cout << "a * b = " << a * b << "\n";
    std::cout << "a / b = " << a / b << "\n";     // تقسیم صحیح! (۳)
    std::cout << "a % b = " << a % b << "\n";     // باقیمانده (۱)
    std::cout << "تقسیم اعشاری: " << static_cast<double>(a) / b << "\n";

    // افزایش و کاهش
    int c = 5;
    c++; ++c; c--;             // پیش/پس‌افزایش فرقشان در مقدار بازگشتی است
    std::cout << "c بعد از ++/++/--: " << c << "\n";

    // عملگرهای مقایسه‌ای — نتیجه bool
    std::cout << std::boolalpha;
    std::cout << "a > b: "  << (a > b)  << "\n";
    std::cout << "a == b: " << (a == b) << "\n";
    std::cout << "a != b: " << (a != b) << "\n";

    // عملگرهای منطقی: && (و), || (یا), ! (نقیض)
    bool adult = true, employed = false;
    std::cout << "adult && employed: " << (adult && employed) << "\n";
    std::cout << "adult || employed: " << (adult || employed) << "\n";
    std::cout << "!adult: " << (!adult) << "\n";

    // عملگرهای بیتی (Bitwise): روی بیت‌های عدد
    int x = 0b1100, y = 0b1010;
    std::cout << "x & y = " << (x & y) << "\n";   // AND → 8
    std::cout << "x | y = " << (x | y) << "\n";   // OR  → 14
    std::cout << "x ^ y = " << (x ^ y) << "\n";   // XOR → 6
    std::cout << "x << 1 = " << (x << 1) << "\n"; // شیفت چپ → 24
    std::cout << "x >> 1 = " << (x >> 1) << "\n"; // شیفت راست → 6

    // عملگر سه‌تایی (ternary)
    int max = (a > b) ? a : b;
    std::cout << "بزرگ‌ترین: " << max << "\n";

    return 0;
}
