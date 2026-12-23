// ch01_hello.cpp — فصل ۱: اولین برنامه، ساختار پایه و تحلیل اجزا
// compile: g++ -Wall -Wextra -std=c++20 ch01_hello.cpp -o ch01_hello
#include <iostream>   // std::cout / std::cin — ورودی خروجی استاندارد
#include <string>

int main() {
    // std:: یعنی namespace کتابخانهٔ استاندارد — بدون using namespace بنویسید
    std::cout << "سلام دنیا!\n";

    // خواندن ورودی: getline کل خط را می‌گیرد (operator>> فقط تا فاصله)
    std::string name;
    std::cout << "نام خود را وارد کنید: ";
    if (std::getline(std::cin, name) && !name.empty()) {
        std::cout << "سلام " << name << "!\n";
    } else {
        std::cout << "ورودی خالی بود — سلام بی‌نام!\n";
    }

    // exit code: صفر یعنی موفقیت؛ در bash با echo $? ببینید
    return 0;
}
