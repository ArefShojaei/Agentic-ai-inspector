// درس ۱۰: Copy Semantics و Move Semantics — قانون پنج (Rule of Five)
// ====================================================================
// هر کلاسی که منبع مدیریت می‌کند باید پنج تابع ویژه را تعریف کند:
//   1) مخرب (destructor)
//   2) سازنده کپی (copy constructor)
//   3) عملگر انتساب کپی (copy assignment)
//   4) سازنده انتقال (move constructor)      ← C++11
//   5) عملگر انتساب انتقال (move assignment) ← C++11
// اگر منبعی مدیریت نمی‌کنید، «قانون صفر» است: هیچ‌کدام را ننویسید!
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_10 examples/10_copy_move.cpp && /tmp/ex_10

#include <iostream>
#include <string>
#include <utility>   // std::move

class Buffer {
private:
    std::string label;
    int* data;
    size_t size_;

    void release() { delete[] data; data = nullptr; }

public:
    // سازنده معمولی
    Buffer(const std::string& label_, size_t n)
        : label(label_), data(new int[n]()), size_(n) {
        std::cout << "[" << label << "] ساخته شد (" << size_ << " خانه)\n";
    }

    // (۱) مخرب
    ~Buffer() {
        std::cout << "[" << label << "] مخرب — آزادسازی حافظه\n";
        release();
    }

    // (۲) سازنده کپی — «عمیق» کپی می‌گیریم (deep copy)
    Buffer(const Buffer& other)
        : label(other.label + "-کپی"), data(new int[other.size_]), size_(other.size_) {
        for (size_t i = 0; i < size_; ++i) data[i] = other.data[i];
        std::cout << "[" << label << "] سازنده کپی اجرا شد\n";
    }

    // (۳) عملگر انتساب کپی — copy-and-swap یا بررسی خودانتسابی
    Buffer& operator=(const Buffer& other) {
        if (this != &other) {              // جلوگیری از a = a
            int* fresh = new int[other.size_];
            for (size_t i = 0; i < other.size_; ++i) fresh[i] = other.data[i];
            release();
            data = fresh;
            size_ = other.size_;
            label = other.label + "-انتساب";
        }
        std::cout << "[" << label << "] انتساب کپی اجرا شد\n";
        return *this;
    }

    // (۴) سازنده انتقال (move) — «دزدیدن» منبع به‌جای کپی؛ ارزان!
    //     other را تهی می‌کنیم تا مخربش دوباره حافظه را آزاد نکند
    Buffer(Buffer&& other) noexcept
        : label(std::move(other.label) + "-منتقل"), data(other.data), size_(other.size_) {
        other.data = nullptr;
        other.size_ = 0;
        std::cout << "[" << label << "] سازنده move اجرا شد (هیچ کپبی انجام نشد)\n";
    }

    // (۵) عملگر انتساب انتقال
    Buffer& operator=(Buffer&& other) noexcept {
        if (this != &other) {
            release();
            data = other.data;             size_ = other.size_;
            label = std::move(other.label) + "-انتقال";
            other.data = nullptr;          other.size_ = 0;
        }
        std::cout << "[" << label << "] انتساب move اجرا شد\n";
        return *this;
    }

    void set(size_t i, int v) { if (i < size_) data[i] = v; }
    int get(size_t i) const { return i < size_ ? data[i] : -1; }
    size_t size() const { return size_; }
};

Buffer makeBuffer() {                       // تابعی که شی برمی‌گرداند
    Buffer b("موقت", 1000000);              // شی محلی
    b.set(0, 7);
    return b;                                // move (یا RVO: حذف کامل کپی!)
}

int main() {
    std::cout << "=== کپی (گران) ===\n";
    Buffer original("اصلی", 3);
    original.set(0, 42);
    Buffer copied = original;               // copy constructor
    std::cout << "کپی دید: " << copied.get(0) << " (مستقل از اصلی)\n";

    std::cout << "\n=== move (ارزان) ===\n";
    Buffer moved = std::move(original);     // std::move فقط lvalue را rvalue می‌کند
    std::cout << "بعد از move، اندازه original: " << moved.size() << "\n";
    std::cout << "moved دید: " << moved.get(0) << "\n";
    // ⚠️ بعد از move، فقط باید original را تخریب یا مقداردهی مجدد کنیم

    std::cout << "\n=== بازگشت از تابع (RVO/move) ===\n";
    Buffer big = makeBuffer();
    std::cout << "اندازه big: " << big.size() << " — خانه اول: " << big.get(0) << "\n";

    std::cout << "\n=== پایان main — مخرب‌ها به ترتیب معکوس ===\n";
    return 0;
}
