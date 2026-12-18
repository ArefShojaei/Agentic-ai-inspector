// درس ۷: مرجع‌ها (References) و اشاره‌گرها (Pointers)
// =====================================================
// reference یک «نام مستعار» برای یک متغیر است؛ pointer آدرس حافظه را نگه می‌دارد.
// این درس پایه درک move semantics (درس ۱۱) است — با دقت بخوانید.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_07 examples/07_references_pointers.cpp && /tmp/ex_07

#include <iostream>

void addTen(int& x) { x += 10; }   // reference: تغییر روی خود متغیر اثر می‌گذارد
void addFive(int* p) { *p += 5; }  // pointer: باید آدرس بدهیم و * برای dereference
int  copyVal(int x)  { return x * 2; } // کپی: روی اصلی اثری ندارد

int main() {
    int a = 10;

    // --- reference ---
    int& ref = a;     // ref یک نام مستعار برای a است
    ref = 20;
    std::cout << "a بعد از تغییر ref: " << a << "\n";  // → 20

    addTen(a);
    std::cout << "a بعد از addTen: " << a << "\n";      // → 30

    // --- pointer ---
    int* p = &a;      // p آدرس a را نگه می‌دارد (& = آدرس‌یاب)
    std::cout << "آدرس a: " << p << "\n";
    std::cout << "مقدار از طریق p: " << *p << "\n";     // * = dereference

    *p = 50;
    std::cout << "a بعد از *p = 50: " << a << "\n";

    addFive(&a);
    std::cout << "a بعد از addFive: " << a << "\n";

    // کپی مقدار — بدون اثر
    int b = copyVal(a);
    std::cout << "b (کپی): " << b << " — a هنوز: " << a << "\n";

    // pointer تهی (null) — مدرن با nullptr
    int* np = nullptr;
    if (np == nullptr) std::cout << "np تهی است و نباید dereference شود\n";

    // const reference: فقط‌خواندنی؛ برای پارامترهای سنگین بدون کپی
    const std::string& msg = "سلام";
    std::cout << msg << " (const ref بدون کپی)\n";

    // خلاصه انتخاب ابزار (قاعده مدرن C++):
    //  - object را داریم و همیشه پر است → reference (const T& برای ورودی)
    //  - می‌تواند تهی باشد یا مالکیت منتقل شود → pointer / smart pointer
    return 0;
}
