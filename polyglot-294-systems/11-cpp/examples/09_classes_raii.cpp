// درس ۹: کلاس‌ها — سازنده، مخرب و RAII (درس مفصل)
// ==================================================
// RAII (Resource Acquisition Is Initialization) مهم‌ترین ایده C++ است:
// منبع (حافظه، فایل، قفل، ...) در سازنده گرفته می‌شود و در مخرب آزاد می‌شود.
// چون مخرب به‌طور خودکار هنگام خروج از scope اجرا می‌شود، هیچ منبعی «فراموش» نمی‌شود —
// حتی موقع exception! (این همان دلیلی که C++ نیازی به finally ندارد.)
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_09 examples/09_classes_raii.cpp && /tmp/ex_09

#include <iostream>
#include <string>
#include <vector>

class Logger {
private:                       // encapsulation: اعضای خصوصی
    std::string name;
    std::vector<std::string> buffer;

public:
    // سازنده (constructor)
    explicit Logger(const std::string& name_)
        : name(name_) {        // member initializer list — روش استاندارد مقداردهی
        std::cout << "[" << name << "] راه‌اندازی شد (سازنده)\n";
    }

    // مخرب (destructor) — با ~ شروع می‌شود، خودکار صدا زده می‌شود
    ~Logger() {
        std::cout << "[" << name << "] بسته شد (مخرب) — "
                  << buffer.size() << " رکورد در بافر بود\n";
    }

    void log(const std::string& msg) {
        buffer.push_back(msg);
        std::cout << "[" << name << "] " << msg << "\n";
    }
};

// یک resource واقعی با RAII: شمارنده را در سازنده زیاد و در مخرب کم می‌کنیم
int gActiveResources = 0;

class FileHandle {
public:
    explicit FileHandle(const std::string& path) {
        ++gActiveResources;
        std::cout << "باز کردن «" << path << "» — منابع فعال: " << gActiveResources << "\n";
    }
    ~FileHandle() {
        --gActiveResources;
        std::cout << "بستن فایل — منابع فعال: " << gActiveResources << "\n";
    }
    void write(const std::string& s) { std::cout << "نوشتن: " << s << "\n"; }
};

void riskyFunction() {
    FileHandle f("data.txt");
    f.write("hello");
    // حتی اگر اینجا exception پرتاب شود، مخرب f اجرا می‌شود (stack unwinding)
}

int main() {
    std::cout << "=== سناریوی ۱: scope معمولی ===\n";
    {
        Logger log("app");
        log.log("برنامه شروع شد");
        log.log("در حال پردازش");
    }  // ← اینجا مخرب خودکار اجرا می‌شود

    std::cout << "\n=== سناریوی ۲: RAII روی منبع ===\n";
    std::cout << "منابع فعال قبل: " << gActiveResources << "\n";
    riskyFunction();
    std::cout << "منابع فعال بعد: " << gActiveResources << " (۰ = نشتی حافظه نیست!)\n";

    std::cout << "\n=== سناریوی ۳: مخرب با exception هم اجرا می‌شود ===\n";
    try {
        FileHandle g("temp.txt");
        throw std::runtime_error("خطای شبیه‌سازی‌شده!");
    } catch (const std::exception& e) {
        std::cout << "گرفته شد: " << e.what()
                  << " — و مخبر گ قبل از catch اجرا شد\n";
    }

    return 0;
}
