// درس ۲: متغیرها، انواع داده و auto
// ====================================
// در C++ هر متغیر یک نوع مشخص دارد که در زمان کامپایل معلوم است.
// انواع پایه: int, double, bool, char, std::string + انواع مدرن مثل auto.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_02 examples/02_variables.cpp && /tmp/ex_02

#include <iostream>
#include <string>
#include <limits>

int main() {
    int age = 25;                 // عدد صحیح
    double price = 19.99;          // عدد اعشاری (float دقت کمتری دارد)
    bool isActive = true;          // بولین
    char grade = 'A';              // یک کاراکتر
    std::string city = "تهران";    // رشته (همیشه با std::string، نه آرایه char)

    // const = غیرقابل تغییر؛ پیش‌فرض خوب شما باشد
    const double PI = 3.14159;

    std::cout << "سن: " << age << "\n";
    std::cout << "قیمت: " << price << "\n";
    std::cout << "فعال: " << std::boolalpha << isActive << "\n"; // boolalpha: چاپ true/false
    std::cout << "نمره: " << grade << "\n";
    std::cout << "شهر: " << city << "\n";
    std::cout << "عدد پی: " << PI << "\n";

    // auto: کامپایلر از مقدار سمت راست، نوع را حد می‌زند (type deduction)
    auto count = 10;          // int
    auto rate = 2.5;          // double
    auto title = std::string("عنوان"); // std::string
    std::cout << "auto count=" << count << " rate=" << rate
              << " title=" << title << "\n";

    // محدوده هر نوع (overflow را جدی بگیرید!)
    std::cout << "بیشترین int: " << std::numeric_limits<int>::max() << "\n";
    std::cout << "کمترین int:  " << std::numeric_limits<int>::min() << "\n";

    // تبدیل نوع (casting) — مدرن با static_cast
    double d = 9.7;
    int truncated = static_cast<int>(d);
    std::cout << "9.7 به int تبدیل شد: " << truncated << "\n";

    // بلوک scope: متغیر فقط در بلوک خودش زنده است
    {
        auto temp = 42;
        std::cout << "داخل بلوک: " << temp << "\n";
    } // temp اینجا نابود شد؛ بیرون قابل دسترسی نیست

    return 0;
}
