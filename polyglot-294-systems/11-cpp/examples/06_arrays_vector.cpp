// درس ۶: آرایه‌ها و std::vector
// ===============================
// آرایه خام (C array) اندازه ثابت دارد؛ std::vector آرایه‌ی پویا (auto-resize)
// و پرکاربردترین کانتینر STL است: push_back, size, at, iterator, ...
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_06 examples/06_arrays_vector.cpp && /tmp/ex_06

#include <iostream>
#include <vector>
#include <array>     // std::array: آرایه با اندازه ثابت + رابط STL

int main() {
    // آرایه خام — اندازه باید هنگام کامپایل معلوم باشد
    int scores[5] = {90, 85, 70, 60, 100};
    std::cout << "اولین نمره (آرایه خام): " << scores[0] << "\n";
    std::cout << "آخرین نمره: " << scores[4] << "\n";

    // std::array — نسخه مدرن آرایه ثابت با متدها
    std::array<int, 3> codes = {10, 20, 30};
    std::cout << "std::array size: " << codes.size() << "\n";

    // std::vector — آرایه پویا؛ ستون فقرات برنامه‌های C++ واقعی
    std::vector<int> nums;            // خالی
    nums.push_back(10);              // افزودن به انتها
    nums.push_back(20);
    nums.push_back(30);
    nums.push_back(40);

    std::cout << "اندازه vector: " << nums.size() << "\n";
    std::cout << "عناصر: ";
    for (int v : nums) std::cout << v << " ";
    std::cout << "\n";

    // at() با بررسی محدوده (exception می‌دهد) — [] چک نمی‌کند (خطرناک!)
    std::cout << "nums.at(1) = " << nums.at(1) << "\n";

    // تغییر و حذف
    nums[1] = 99;                     // جایگزینی
    nums.pop_back();                  // حذف از انتها
    std::cout << "بعد از تغییر/حذف: ";
    for (int v : nums) std::cout << v << " ";
    std::cout << "\n";

    // vector دو بعدی (ماتریس)
    std::vector<std::vector<int>> matrix = {
        {1, 2, 3},
        {4, 5, 6}
    };
    std::cout << "matrix[1][2] = " << matrix[1][2] << "\n";   // → 6

    // ساخت با اندازه اولیه و مقدار پیش‌فرض
    std::vector<std::string> names(3, "نامشخص");
    for (const auto& nm : names) std::cout << nm << " | ";
    std::cout << "\n";

    // برش/insert: درج در وسط
    std::vector<int> v2 = {1, 2, 5};
    v2.insert(v2.begin() + 2, 3);      // درج ۳ در اندیس ۲
    v2.erase(v2.begin());             // حذف اولین عنصر
    std::cout << "بعد از insert/erase: ";
    for (int v : v2) std::cout << v << " ";
    std::cout << "\n";

    return 0;
}
