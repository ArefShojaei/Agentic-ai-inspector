// ch10_containers.cpp — فصل ۱۰: containerها، reserve، map/unordered_map
// Compile: g++ -Wall -Wextra -std=c++20 ch10_containers.cpp -o ch10

#include <chrono>
#include <deque>
#include <iostream>
#include <map>
#include <string>
#include <unordered_map>
#include <vector>

// شمارش کلمات با unordered_map — O(1) میانگین برای هر درج
std::unordered_map<std::string, int> wordCount(const std::string& text) {
    std::unordered_map<std::string, int> counts;
    std::string word;
    for (char c : text) {
        if (c == ' ' || c == '\n') {
            if (!word.empty()) { ++counts[word]; word.clear(); }
        } else word += c;
    }
    if (!word.empty()) ++counts[word];
    return counts;
}

int main() {
    // --- vector: reserve حذف چندین reallocation ---
    std::vector<int> v;
    v.reserve(1000);
    for (int i = 0; i < 1000; ++i) v.push_back(i);
    std::cout << "vector: size=" << v.size() << " capacity=" << v.capacity() << '\n';

    // --- map: مرتب (درخت قرمز-سیاه)، iteration به‌ترتیب کلید ---
    std::map<std::string, int> sorted{{"c", 3}, {"a", 1}, {"b", 2}};
    for (const auto& [k, val] : sorted) std::cout << k << '=' << val << ' ';
    std::cout << " ← map مرتب است\n";

    // --- unordered_map: hash — ترتیب نامشخص، میانگین O(1) ---
    auto counts = wordCount("the quick brown fox jumps over the lazy dog the end");
    std::cout << "count[the] = " << counts["the"] << '\n';

    // --- مقایسهٔ عملی map و unordered_map (جستجوی ۳۰۰هزار کلید) ---
    constexpr int N = 300'000;
    std::map<int, int> om;
    std::unordered_map<int, int> um;
    um.reserve(static_cast<std::size_t>(N));
    for (int i = 0; i < N; ++i) { om.emplace(i, i); um.emplace(i, i); }

    auto t0 = std::chrono::steady_clock::now();
    long long s1 = 0;
    for (int i = 0; i < N; ++i) { if (auto it = om.find(i); it != om.end()) s1 += it->second; }
    auto t1 = std::chrono::steady_clock::now();
    long long s2 = 0;
    for (int i = 0; i < N; ++i) { if (auto it = um.find(i); it != um.end()) s2 += it->second; }
    auto t2 = std::chrono::steady_clock::now();

    auto ms = [](auto a, auto b) {
        return std::chrono::duration_cast<std::chrono::milliseconds>(b - a).count();
    };
    std::cout << "map          lookup: " << ms(t0, t1) << " ms (O(log n))\n";
    std::cout << "unordered_map lookup: " << ms(t1, t2) << " ms (O(1) میانگین)\n";

    // --- deque: push_front و push_back هر دو O(1) ---
    std::deque<int> dq;
    dq.push_back(2); dq.push_front(1); dq.push_back(3);
    std::cout << "deque: " << dq.front() << ' ' << dq.back() << '\n';

    // --- array: سایز ثابت روی stack، بدون allocation ---
    std::array<int, 5> arr{1, 2, 3, 4, 5};
    std::cout << "array sum: " << arr[0] + arr[4] << '\n';
    return 0;
}
