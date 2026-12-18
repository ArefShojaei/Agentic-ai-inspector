// درس ۱۲: کلاس مجرد (Abstract) و Interface
// ============================================
// کلاسی که حداقل یک «تابع مجرد خالص» (= 0) داشته باشد مجرد است و نمی‌توان
// از آن نمونه ساخت. اگر همه توابع مجرد باشند، معادل interface زبان‌های دیگر است.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_12 examples/12_abstract_interface.cpp && /tmp/ex_12

#include <iostream>
#include <memory>
#include <string>
#include <vector>

// ==== یک «interface» — فقط توابع مجرد خالص ====
class Notifier {
public:
    virtual ~Notifier() = default;
    virtual void send(const std::string& to, const std::string& message) = 0;
    virtual std::string channel() const = 0;
};

// ==== پیاده‌سازی‌های مختلف ====
class EmailNotifier : public Notifier {
public:
    void send(const std::string& to, const std::string& message) override {
        std::cout << "ایمیل به " << to << ": " << message << "\n";
    }
    std::string channel() const override { return "email"; }
};

class SmsNotifier : public Notifier {
public:
    void send(const std::string& to, const std::string& message) override {
        std::cout << "SMS به " << to << ": " << message << "\n";
    }
    std::string channel() const override { return "sms"; }
};

// ==== کلاس مجرد: ترکیب متد مجرد + متد پیاده‌شده ====
class Shape {
public:
    virtual ~Shape() = default;
    virtual double area() const = 0;          // مجرد خالص — فرزند باید بنویسد
    virtual std::string name() const = 0;
    // متد پیاده‌شده که متدهای مجرد فرزند را استفاده می‌کند (Template Method)
    void report() const {
        std::cout << name() << " مساحت: " << area() << "\n";
    }
};

class Circle : public Shape {
    double r;
public:
    explicit Circle(double r_) : r(r_) {}
    double area() const override { return 3.14159265358979 * r * r; }
    std::string name() const override { return "دایره(r=" + std::to_string(r) + ")"; }
};

class Rect : public Shape {
    double w, h;
public:
    Rect(double w_, double h_) : w(w_), h(h_) {}
    double area() const override { return w * h; }
    std::string name() const override { return "مستطیل"; }
};

int main() {
    // Shape s;  ← خطای کامپایل! کلاس مجرد را نمی‌توان instantiate کرد

    std::cout << "=== interface Notifier با دو پیاده‌سازی ===\n";
    std::vector<std::unique_ptr<Notifier>> channels;
    channels.push_back(std::make_unique<EmailNotifier>());
    channels.push_back(std::make_unique<SmsNotifier>());

    for (const auto& n : channels) {
        n->send("0912...", "کد تایید شما: ۱۲۳۴");   // polymorphism
    }

    std::cout << "\n=== کلاس مجرد Shape + Template Method ===\n";
    std::vector<std::unique_ptr<Shape>> shapes;
    shapes.push_back(std::make_unique<Circle>(2.0));
    shapes.push_back(std::make_unique<Rect>(3.0, 4.0));

    double total = 0;
    for (const auto& s : shapes) {
        s->report();          // منطق مشترک در کلاس پایه، جزئیات در فرزند
        total += s->area();
    }
    std::cout << "مجموع مساحت‌ها: " << total << "\n";

    return 0;
}
