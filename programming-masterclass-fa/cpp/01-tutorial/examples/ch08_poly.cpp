// ch08_poly.cpp — فصل ۸: وراثت، virtual، override، abstract، virtual dtor
// Compile: g++ -Wall -Wextra -std=c++20 ch08_poly.cpp -o ch08

#include <iostream>
#include <memory>
#include <vector>

// کلاس abstract: دارای pure virtual
class Shape {
public:
    virtual ~Shape() = default;                  // ⚠️ حیاتی: بدون این، delete از پایه UB است
    virtual double area() const = 0;             // pure virtual
    virtual const char* name() const = 0;
};

class Circle final : public Shape {              // final: دیگر کسی از این ارث نمی‌برد
public:
    explicit Circle(double r) : r_(r) {}
    double area() const override { return 3.14159265358979 * r_ * r_; }
    const char* name() const override { return "Circle"; }
private:
    double r_;
};

class Rect : public Shape {
public:
    Rect(double w, double h) : w_(w), h_(h) {}
    double area() const override { return w_ * h_; }
    const char* name() const override { return "Rect"; }
private:
    double w_, h_;
};

int main() {
    // نگه‌داری اشیاء polymorphic در heap از طریق pointer پایه (با unique_ptr)
    std::vector<std::unique_ptr<Shape>> shapes;
    shapes.push_back(std::make_unique<Circle>(2.0));
    shapes.push_back(std::make_unique<Rect>(3.0, 4.0));

    // dynamic dispatch: تابع درست بر اساس «نوع واقعی» شیء صدا زده می‌شود
    double total = 0;
    for (const auto& s : shapes) {
        std::cout << s->name() << " area = " << s->area() << '\n';
        total += s->area();
    }
    std::cout << "مجموع مساحت‌ها = " << total << '\n';

    // slice: مقدارِ derived به base «کپی» شود → بخش derived قطع می‌شود
    Rect r{1, 2};
    if (false) {
        // Shape s = r;   // ⚠️ object slicing — فقط بخش Shape کپی می‌شود
    }

    // دام مشهور: فراخوانی virtual در constructor پایه
    struct Base {
        Base() { hook(); }                       // ⚠️ اینجا نسخهٔ Base اجرا می‌شود نه Derived!
        virtual void hook() { std::puts("Base::hook"); }
    };
    struct Derived : Base {
        void hook() override { std::puts("Derived::hook"); }
    };
    Derived d;                                    // چاپ می‌شود: Base::hook

    return 0;
}
