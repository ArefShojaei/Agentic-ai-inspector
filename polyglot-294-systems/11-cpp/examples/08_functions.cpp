// درس ۸: توابع — Overload، مقدار پیش‌فرض و Overload Resolution
// ==============================================================
// در C++ چند تابع هم‌نام می‌توانیم داشته باشیم (overload) با پارامترهای متفاوت.
// همچنین می‌توانیم برای پارامترها مقدار پیش‌فرض بگذاریم.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_08 examples/08_functions.cpp && /tmp/ex_08

#include <iostream>
#include <string>

// --- overload: یک نام، امضا (signature) های مختلف ---
int    power(int base);                   // یک پارامتر
int    power(int base, int exp);          // دو پارامتر
double power(double base, int exp);      // نوع متفاوت

int power(int base) { return base * base; }              // مربع
int power(int base, int exp) {
    int result = 1;
    for (int i = 0; i < exp; ++i) result *= base;
    return result;
}
double power(double base, int exp) {
    double result = 1.0;
    for (int i = 0; i < exp; ++i) result *= base;
    return result;
}

// --- مقدار پیش‌فرض: از راست به چپ، یک‌جا در تعریف ---
std::string greet(const std::string& name, const std::string& prefix = "آقای/خانم") {
    return prefix + " " + name;
}

// --- پارامتر خروجی با reference (out-param) ---
void divmod(int a, int b, int& quotient, int& remainder) {
    quotient = a / b;
    remainder = a % b;
}

int main() {
    // overload resolution: کامپایلر بر اساس آرگومان‌ها تابع درست را انتخاب می‌کند
    std::cout << "power(3)         = " << power(3) << "\n";        // int,int → مربع
    std::cout << "power(2, 10)      = " << power(2, 10) << "\n";     // int,int,int
    std::cout << "power(2.5, 2)     = " << power(2.5, 2) << "\n";   // double,int

    // مقدار پیش‌فرض
    std::cout << greet("احمدی") << "\n";                       // بدون prefix
    std::cout << greet("احمدی", "دکتر") << "\n";               // با prefix

    // out-parameter
    int q, r;
    divmod(17, 5, q, r);
    std::cout << "17 ÷ 5 → خارج‌قسمت " << q << " باقیمانده " << r << "\n";

    return 0;
}
