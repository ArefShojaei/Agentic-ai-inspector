// ch09_concepts.cpp — فصل ۹: conceptهای C++20 — قیدهای نام‌دار روی نوع
// Compile: g++ -Wall -Wextra -std=c++20 ch09_concepts.cpp -o ch09b

#include <concepts>
#include <iostream>
#include <string>
#include <vector>

// --- تعریف concept خودمان ---
template <typename T>
concept Numeric = std::integral<T> || std::floating_point<T>;

// فورم قدیمی SFINAE (فقط برای خواندن کدهای موجود!) — در کد جدید ننویسید:
template <typename T, std::enable_if_t<Numeric<T>, int> = 0>
T legacyDouble(T v) { return v * 2; }

// --- فرم C++20: concept به‌جای typename ---
template <Numeric T>
T doubleOf(T v) { return v * 2; }

// --- requires-clause با عبارت‌های پیچیده (has member function) ---
template <typename T>
concept Greetable = requires(const T t, std::ostream& os) {
    { t.greet(os) } -> std::same_as<void>;
    typename T::Language;
};

class PersianGreeter {
public:
    using Language = int;    // فقط برای نشان دادن typename T::Language
    void greet(std::ostream& os) const { os << "درود!\n"; }
};

template <Greetable G>
void runGreeter(const G& g) { g.greet(std::cout); }

// --- overload بر اساس concept: قوی‌ترِ match برنده می‌شود ---
template <std::integral T>  T kind(T) { return 1; }
template <std::floating_point T> T kind(T) { return 2; }

int main() {
    static_assert(Numeric<int>);
    static_assert(Numeric<double>);
    static_assert(!Numeric<std::string>);

    std::cout << doubleOf(21)  << '\n';   // int: 42
    std::cout << doubleOf(1.5) << '\n';   // double: 3
    // std::cout << doubleOf("متن");     // ERROR خوانا: constraint Numeric<T> not satisfied

    std::cout << legacyDouble(8) << '\n'; // همان خروجی، سینتکس زشت قدیمی

    PersianGreeter g;
    runGreeter(g);                        // satisfies Greetable

    std::cout << kind(10) << kind(3.14) << '\n';   // 1 و 2 — overload selection

    // پیام خطای مفهومی را اینجا ببینید (خط زیر را از کامنت خارج کنید):
    // std::vector<int> v;
    // doubleOf(v);   // → «constraint not satisfied: Numeric<std::vector<int>>»
    return 0;
}
