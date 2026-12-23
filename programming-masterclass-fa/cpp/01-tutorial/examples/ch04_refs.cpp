// ch04_refs.cpp — فصل ۴: reference در برابر pointer، مدل‌های عبور آرگومان
// Compile: g++ -Wall -Wextra -std=c++20 ch04_refs.cpp -o ch04

#include <iostream>
#include <string>
#include <utility>

// مدل ۱: by value — کپی کامل؛ فقط برای انواع کوچک یا وقتی تغییرِ محلی لازم داریم
std::string shouting(std::string s) {
    for (auto& c : s) c = static_cast<char>(std::toupper(static_cast<unsigned char>(c)));
    return s;
}

// مدل ۲: by reference — تغییر واقعی آرگومان فراخواننده
void toUpperRef(std::string& s) {
    for (auto& c : s) c = static_cast<char>(std::toupper(static_cast<unsigned char>(c)));
}

// مدل ۳: by const reference — فقط خواندن بدون کپی (پیش‌فرض برای ورودی بزرگ)
std::size_t countSpaces(const std::string& s) {
    std::size_t n = 0;
    for (char c : s) if (c == ' ') ++n;
    return n;
}

// مدل ۴: by move — مالکیت محتوای rvalue را می‌گیریم (فصل ۷)
class Bag {
public:
    explicit Bag(std::string content) : content_(std::move(content)) {}   // by value + move: بهینه
    const std::string& content() const { return content_; }
private:
    std::string content_;
};

int main() {
    std::string name = "sara ahmadi";

    std::cout << "shouting: " << shouting(name) << '\n';     // name دست‌نخورده
    std::cout << "name هنوز: " << name << '\n';

    toUpperRef(name);                                        // تغییر واقعی
    std::cout << "بعد از toUpperRef: " << name << '\n';

    std::cout << "تعداد فاصله‌ها: " << countSpaces("a b c d") << '\n';

    Bag bag{"hello"};
    std::cout << "bag content: " << bag.content() << '\n';

    // --- reference در برابر pointer: جداول زنده ---
    int  x = 10;
    int& r = x;      // reference: باید همان روز اول مقید شود، null ندارد، rebind نمی‌شود
    int* p = &x;     // pointer: می‌تواند null باشد و بعداً جای دیگر را نشان دهد

    r = 20;          // مثل خود x — بدون dereference
    *p = 30;         // با dereference

    std::cout << "x=" << x << '\n';

    p = nullptr;     // مجاز
    // int& r2 = nullptr;  // ERROR: reference به null ندارد — از کامنت خارج کنید

    // null-check فقط برای pointer معنا دارد
    if (p == nullptr) std::cout << "p الان null است\n";

    return 0;
}
