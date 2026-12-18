// درس ۳: رشته‌ها و متدهای std::string
// =====================================
// std::string یک کلاس مدرن رشته است که خودش حافظه را مدیریت می‌کند (RAII).
// متدهای پرکاربرد: size/length, substr, find, append, compare, replace, ...
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_03 examples/03_strings.cpp && /tmp/ex_03

#include <iostream>
#include <string>
#include <algorithm>

int main() {
    std::string s = "سلام دنیا";
    std::string t("دنیا");   // ساخت مستقیم با سازنده

    // طول و خالی‌بودن
    std::cout << "طول (بایت): " << s.size() << "\n";   // UTF-8: هر حرف فارسی ۲ بایت
    std::cout << "خالی است؟ " << std::boolalpha << s.empty() << "\n";

    // اتصال رشته‌ها
    std::string joined = s + " — " + t;
    std::cout << "چسبیده: " << joined << "\n";
    joined += "!";                      // append
    std::cout << "بعد از +=: " << joined << "\n";

    // substr: برش رشته
    std::string sub = s.substr(0, 5);   // ۵ بایت اول
    std::cout << "برش: " << sub << "\n";

    // find: جستجو — اگر پیدا نشود npos برمی‌گرداند
    size_t pos = s.find("دنیا");
    if (pos != std::string::npos)
        std::cout << "\"دنیا\" در بایت " << pos << " پیدا شد\n";
    else
        std::cout << "پیدا نشد\n";

    // مقایسه و برابری
    std::cout << "s == t؟ " << (s == t ? "بله" : "نه") << "\n";

    // replace
    std::string msg = "C++ خوب است";
    msg.replace(0, 3, "C+++");         // جایگزینی از بایت ۰ به طول ۳
    std::cout << "replace: " << msg << "\n";

    // معروف‌ترین الگوریتم‌های رشته‌ای (از <algorithm>)
    std::string original = "abcabc";
    std::string reversed = original;
    std::reverse(reversed.begin(), reversed.end());       // معکوس
    std::cout << "معکوس: " << reversed << "\n";

    // تبدیل رشته به عدد
    std::string numStr = "42";
    int n = std::stoi(numStr);          // string to int
    double d = std::stod("3.14");       // string to double
    std::cout << "stoi: " << n << " stod: " << d << "\n";

    // تبدیل عدد به رشته
    std::string back = std::to_string(2024);
    std::cout << "to_string: " << back << "\n";

    return 0;
}
