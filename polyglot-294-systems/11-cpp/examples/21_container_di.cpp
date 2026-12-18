// درس ۲۱: Service Container و DI (#7, #8)
// ==========================================
// Container سرویس‌ها را نگه می‌دارد و «تزریق وابستگی» انجام می‌دهد:
// کلاس‌ها خودشان وابستگی‌ها را نمی‌سازند، از Container می‌گیرند ( IoC ).
// پیاده‌سازی با map<string, std::any> + type-safe resolve با template.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_21 examples/21_container_di.cpp && /tmp/ex_21

#include <iostream>
#include <any>
#include <functional>
#include <map>
#include <memory>
#include <string>
#include <typeindex>

// سرویس نمونه
class Logger {
public:
    void info(const std::string& msg) const { std::cout << "[LOG] " << msg << "\n"; }
};

class Mailer {
    const Logger& logger;          // وابستگی تزریق‌شده (constructor injection)
public:
    explicit Mailer(const Logger& l) : logger(l) {}
    void send(const std::string& to) const { logger.info("ارسال ایمیل به " + to); }
};

class Container {
    // singleton ها: نمونه اشتراکی با عمر طولانی کانتینر
    std::map<std::type_index, std::shared_ptr<void>> singletons_;
    // factory ها: هر بار resolve یک نمونه تازه می‌سازند
    std::map<std::type_index, std::function<std::any()>> factories_;

public:
    // ثبت factory (تزریق وابستگی‌ها داخل lambda انجام می‌شود)
    template <typename T>
    void bind(std::function<std::any()> factory) {
        factories_[std::type_index(typeid(T))] = std::move(factory);
    }

    // ثبت singleton
    template <typename T>
    void singleton(std::shared_ptr<T> instance) {
        singletons_[std::type_index(typeid(T))] = std::move(instance);
    }

    // resolve با اولویت singleton
    template <typename T>
    std::shared_ptr<T> resolve() {
        auto sIt = singletons_.find(std::type_index(typeid(T)));
        if (sIt != singletons_.end())
            return std::static_pointer_cast<T>(sIt->second);
        auto fIt = factories_.find(std::type_index(typeid(T)));
        if (fIt == factories_.end())
            throw std::runtime_error("سرویس ثبت نشده: " + std::string(typeid(T).name()));
        return std::any_cast<std::shared_ptr<T>>(fIt->second());
    }
};

int main() {
    Container c;

    // Logger را singleton می‌کنیم — همه جای برنامه یک نمونه است
    c.singleton<Logger>(std::make_shared<Logger>());

    // Mailer یک factory است: هر بار تازه ساخته می‌شود و Logger به آن تزریق می‌شود
    c.bind<Mailer>([&c]() -> std::any {
        return std::static_pointer_cast<Mailer>(
            std::make_shared<Mailer>(*c.resolve<Logger>()));
    });

    // resolve و استفاده
    auto logger = c.resolve<Logger>();
    logger->info("برنامه راه‌اندازی شد");

    auto mailer1 = c.resolve<Mailer>();
    auto mailer2 = c.resolve<Mailer>();
    mailer1->send("sara@site.com");
    mailer2->send("reza@site.com");
    std::cout << "mailer1 == mailer2؟ "
              << (mailer1 == mailer2 ? "بله" : "نه (factory هر بار نمونه تازه می‌سازد)")
              << "\n";

    // singleton واقعاً یکی است
    auto logger2 = c.resolve<Logger>();
    std::cout << "logger == logger2؟ " << (logger == logger2 ? "بله (singleton)" : "نه") << "\n";

    // سرویس ثبت‌نشده → خطای واضح
    try {
        c.resolve<int>();
    } catch (const std::runtime_error& e) {
        std::cout << "خطا: " << e.what() << "\n";
    }

    return 0;
}
