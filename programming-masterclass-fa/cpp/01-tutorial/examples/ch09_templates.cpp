// ch09_templates.cpp — فصل ۹: function/class template، specialization
// Compile: g++ -Wall -Wextra -std=c++20 ch09_templates.cpp -o ch09

#include <iostream>
#include <stack>
#include <string>
#include <vector>

// --- function template: static polymorphism ---
template <typename T>
const T& maxOf(const T& a, const T& b) { return a < b ? b : a; }

// --- class template: یک stack با دیتای vector ---
template <typename T>
class Stack {
public:
    void push(T v) { data_.push_back(std::move(v)); }

    T pop() {
        T v = std::move(data_.back());
        data_.pop_back();
        return v;
    }
    bool empty() const { return data_.empty(); }
    std::size_t size() const { return data_.size(); }
private:
    std::vector<T> data_;
};

// --- specialization برای نوع خاص: نسخهٔ مخصوص bool ---
template <>
class Stack<bool> {
public:
    void push(bool v) { bits_.push_back(v); std::puts("  (bool specialization)"); }
    bool pop() { bool v = bits_.back(); bits_.pop_back(); return v; }
    bool empty() const { return bits_.empty(); }
private:
    std::vector<bool> bits_;      // بیت‌پک‌شده — بهینه‌تر از vector<Stack<bool> واقعی>
};

int main() {
    std::cout << "maxOf(3, 7) = " << maxOf(3, 7) << '\n';
    std::cout << "maxOf(2.5, 1.5) = " << maxOf(2.5, 1.5) << '\n';
    std::cout << "maxOf(\"a\", \"b\") = " << maxOf(std::string("a"), std::string("b")) << '\n';

    Stack<int> si;
    si.push(1); si.push(2); si.push(3);
    std::cout << "int stack: " << si.pop() << ' ' << si.pop() << '\n';

    Stack<std::string> ss;
    ss.push("سلام");
    ss.push("دنیا");
    std::cout << "string stack: " << ss.pop() << '\n';

    Stack<bool> sb;               // specialization
    sb.push(true); sb.push(false);
    std::cout << "bool stack pop: " << sb.pop() << '\n';

    // template در کامپایل‌زمان instantiation می‌شود؛ یعنی:
    // کد جدا برای int، جدا برای string — صفر هزینهٔ runtime، باینری بزرگ‌تر.
    return 0;
}
