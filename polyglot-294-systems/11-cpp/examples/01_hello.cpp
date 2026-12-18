// درس ۱: سلام دنیا و آشنایی با iostream
// ========================================
// C++ یک زبان کامپایل‌شده و statically-typed است. هر برنامه یک تابع main دارد
// که نقطه شروع اجراست. برای چاپ از کتابخانه استاندارد <iostream> استفاده می‌کنیم.
//
// کامپایل و اجرا:
//   g++ -std=c++17 -Wall -Wextra -o /tmp/ex_01 examples/01_hello.cpp && /tmp/ex_01

#include <iostream>   // ورودی/خروجی استاندارد (cout, cin, cerr)
#include <string>

int main() {
    std::cout << "سلام دنیا!" << std::endl;   // چاپ با رفت به خط جدید
    std::cout << "C++ نسخه " << __cplusplus << "\n"; // ماکروی استاندارد C++

    // cout یک "جریان خروجی" است؛ با << چند مقدار را پشت سرهم می‌چسبانیم
    std::string name = "علی";
    int age = 25;
    std::cout << "نام: " << name << " — سن: " << age << "\n";

    // cerr برای خطاها و لاگ (به stderr می‌رود)
    std::cerr << "این یک پیام خطا نیست؛ فقط نمایش stderr است\n";

    std::cout << "برنامه با موفقیت تمام شد.\n";
    return 0; // خروج موفق از برنامه
}
