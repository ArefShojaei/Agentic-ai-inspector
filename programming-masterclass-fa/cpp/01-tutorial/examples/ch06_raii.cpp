// ch06_raii.cpp — فصل ۶: RAII با فایل — منبع به طول عمر شیء گره می‌خورد
// Compile: g++ -Wall -Wextra -std=c++20 ch06_raii.cpp -o ch06

#include <cstdio>
#include <iostream>
#include <stdexcept>
#include <string>

// scope guard کوچک با lambda (نسخهٔ سادهٔ std::experimental::scope_exit)
template <typename F>
class ScopeExit {
public:
    explicit ScopeExit(F f) : f_(std::move(f)) {}
    ~ScopeExit() { if (armed_) f_(); }                 // در همهٔ مسیرها اجرا می‌شود
    ScopeExit(const ScopeExit&) = delete;
    ScopeExit& operator=(const ScopeExit&) = delete;
private:
    F f_;
    bool armed_ = true;
};

// RAII wrapper برای FILE* — اگر fopen شکست بخورد exception می‌پراند
class FileGuard {
public:
    explicit FileGuard(const char* path, const char* mode)
        : f_(std::fopen(path, mode)) {
        if (!f_) throw std::runtime_error(std::string("cannot open: ") + path);
    }
    ~FileGuard() {
        if (f_) std::fclose(f_);       // تضمین‌شده: حتی اگر exception پرتاب شود
        std::puts("[FileGuard::dtor] closed");
    }
    FileGuard(const FileGuard&) = delete;             // ownership منحصربه‌فرد
    FileGuard& operator=(const FileGuard&) = delete;

    std::FILE* get() const { return f_; }
private:
    std::FILE* f_;
};

static void writeWithRaii() {
    FileGuard out("/tmp/ch06_raii_demo.txt", "w");   // acquisition
    std::fputs("RAII line 1\n", out.get());
    std::fputs("RAII line 2\n", out.get());
}   // dtor خودکار fclose می‌کند — حتی اگر خط بعدی exception بدهد

int main() {
    try {
        writeWithRaii();
        std::cout << "نوشتن با RAII انجام شد.\n";

        // FileGuard روی فایل ناموجود → exception در ctor → منبعی leak نمی‌کند
        FileGuard bad("/nonexistent/path/x.txt", "r");
    } catch (const std::exception& e) {
        std::cout << "خطا (منتظَر): " << e.what() << '\n';
    }

    // scope guard با lambda برای cleanupهای مقطعی
    {
        std::puts("شروع محدودهٔ ویژه");
        auto guard = ScopeExit{[]{ std::puts("پاکسازی محدودهٔ ویژه انجام شد"); }};
        std::puts("کار انجام می‌شود...");
    }   // guard اینجا اجرا می‌شود

    // نمایش فایلِ نوشته‌شده
    if (FileGuard in{"/tmp/ch06_raii_demo.txt", "r"}; in.get()) {
        char line[128];
        while (std::fgets(line, sizeof line, in.get()))
            std::fputs(line, stdout);
    }
    return 0;
}
