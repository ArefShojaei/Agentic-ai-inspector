// ch01_flags.cpp — فصل ۱: نمایش نسخهٔ استاندارد و اثر sanitizer (آموزشی)
// compile: g++ -Wall -Wextra -std=c++20 ch01_flags.cpp -o ch01_flags
#include <iostream>
#include <string>

int main() {
    // __cplusplus مقدار استاندارد کامپایل‌شده را می‌دهد (macro از پیش تعریف‌شده)
    // کانورت به long long تا هشدار format نسوزیم (educational note)
    std::cout << "__cplusplus = " << static_cast<long long>(__cplusplus) << '\n';
    if (__cplusplus >= 202002L) std::cout << "-> compiled as C++20\n";
    else if (__cplusplus >= 201703L) std::cout << "-> compiled as C++17\n";
    else std::cout << "-> older standard!\n";

    // string literal با raw string — حتی می‌توانید newline واقعی داشت
    std::cout << R"(raw "string" بدون escape)" << '\n';

    // exit code غیرصفر = خطا؛ مثال: bash با $? چک می‌کند
    return 0;
}
