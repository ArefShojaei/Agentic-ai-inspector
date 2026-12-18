// درس ۱۸: Smart Pointers — unique_ptr و shared_ptr
// ==================================================
// new/delete دستی در C++ مدرن ممنوع! مالکیت حافظه را به smart pointer بدهید:
//   unique_ptr : مالک انحصاری، سبک و با سربار صفر — پیش‌فرض شما
//   shared_ptr : مالکیت اشتراکی با شمارنده ارجاع (thread-safe بودن شمارنده)
//   weak_ptr   : مشاهده بدون مالکیت — شکستن reference cycle
// همه‌ی این‌ها RAII روی pointer هستند.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_18 examples/18_smart_pointers.cpp && /tmp/ex_18

#include <iostream>
#include <memory>
#include <string>
#include <vector>

class Connection {
    std::string id;
public:
    explicit Connection(const std::string& id_) : id(id_) {
        std::cout << "[" << id << "] اتصال برقرار\n";
    }
    ~Connection() { std::cout << "[" << id << "] اتصال بسته شد\n"; }
    void ping() const { std::cout << "[" << id << "] pong!\n"; }
};

int main() {
    std::cout << "=== unique_ptr: مالک انحصاری ===\n";
    {
        auto conn = std::make_unique<Connection>("db-primary");  // make_ بهتر از new
        conn->ping();
        // auto copy = conn;              // خطای کامپایل! unique_ptr کپی نمی‌شود
        auto moved = std::move(conn);      // فقط انتقال مالکیت
        if (!conn) std::cout << "conn بعد از move تهی شد\n";
        moved->ping();
    }                                        // ← اینجا خودکار delete

    std::cout << "\n=== shared_ptr: مالکیت اشتراکی ===\n";
    {
        auto a = std::make_shared<Connection>("cache");
        std::cout << "تعداد مرجع بعد از ساخت: " << a.use_count() << "\n";  // 1
        {
            auto b = a;                      // کپی مجاز — شمارنده بالا می‌رود
            std::cout << "بعد از کپی: " << a.use_count() << "\n";          // 2
        }
        std::cout << "بعد از پایان scope دوم: " << a.use_count() << "\n";  // 1
    }                                        // آخرین مرجع → delete

    std::cout << "\n=== نگهداری polymorphic در کانتینر ===\n";
    {
        // پرکاربردترین الگوی OOP در C++ مدرن:
        std::vector<std::unique_ptr<Connection>> pool;
        pool.push_back(std::make_unique<Connection>("redis"));
        pool.push_back(std::make_unique<Connection>("mq"));
        for (const auto& c : pool) c->ping();
    }   // همه اتصال‌ها خودکار آزاد می‌شوند — بدون یک delete!

    std::cout << "\n=== weak_ptr: مشاهده بدون مالکیت ===\n";
    auto shared = std::make_shared<Connection>("session");
    std::weak_ptr<Connection> observer = shared;   // use_count را زیاد نمی‌کند
    std::cout << "تعداد مرجع: " << shared.use_count() << "\n";   // هنوز 1
    if (auto locked = observer.lock()) {           // قفل موقت برای استفاده
        locked->ping();
    }
    shared.reset();                                // حذف مالک
    if (observer.expired()) std::cout << "شی منقضی شده — weak_ptr آن را می‌بیند\n";

    std::cout << "\nپایان main\n";
    return 0;
}
