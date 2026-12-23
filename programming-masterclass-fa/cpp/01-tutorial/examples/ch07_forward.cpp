// ch07_forward.cpp — فصل ۷: forwarding reference و perfect forwarding
// Compile: g++ -Wall -Wextra -std=c++20 ch07_forward.cpp -o ch07b

#include <iostream>
#include <string>
#include <utility>

// هدفِ نهایی: این تابع
void inner(const std::string& s)  { std::puts("inner(lvalue const&)"); }
void inner(std::string&& s)       { std::puts("inner(rvalue &&)"); }

// نسخهٔ بد: هرچه بیاید lvalue می‌شود (چون پارامترش اسم دارد!)
template <typename T>
void badWrapper(T&& x) {
    inner(x);                              // همیشه lvalue overload → move از دست می‌رود
}

// نسخهٔ درست: perfect forwarding — lvalue بماند lvalue، rvalue بماند rvalue
template <typename T>
void goodWrapper(T&& x) {
    inner(std::forward<T>(x));             // ✅
}

// کاربرد واقعی: سازندهٔ «به همان شکلِ رسیده» (مثل make_shared/emplace_back)
class Person {
public:
    template <typename T>                 // forwarding reference در ctor
    explicit Person(T&& name) : name_(std::forward<T>(name)) {}
    const std::string& name() const { return name_; }
private:
    std::string name_;
};

int main() {
    std::string s = "باقی";

    std::puts("-- badWrapper --");
    badWrapper(s);                  // inner(const&)  — درست
    badWrapper(std::string{"موقتی"}); // inner(const&) — ⚠️ rvalue بود ولی lvalue رفت!

    std::puts("-- goodWrapper --");
    goodWrapper(s);                  // inner(const&)  ✅
    goodWrapper(std::string{"موقتی"}); // inner(rvalue&&) ✅

    std::puts("-- forwarding ctor --");
    Person a{s};                     // کپی به name_
    Person b{std::string{"موقتی"}};  // move به name_
    std::cout << a.name() << " / " << b.name() << '\n';

    // reference collapsing در یک نگاه:
    // T=std::string&  → T&& = std::string&  (lvalue رسیده)
    // T=std::string   → T&& = std::string&& (rvalue رسیده)
    return 0;
}
