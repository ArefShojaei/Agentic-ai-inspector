// ch12_patterns.cpp — فصل ۱۲: PIMPL، CRTP، type erasure ساده
// Compile: g++ -Wall -Wextra -std=c++20 ch12_patterns.cpp -o ch12b

#include <iostream>
#include <memory>
#include <string>
#include <vector>

// ================= ۱. PIMPL: جزئیات پیاده‌سازی از هدر بیرون می‌روند =================
// فایده: ABI باثبات، include کمتر، کامپایل سریع‌تر
class Service {
public:
    Service();                            // dtor باید در .cpp تعریف شود (unique_ptr<Impl> ناقص)
    ~Service();
    Service(Service&&) noexcept;          // move هم در .cpp (به‌خاطر Impl ناقص)
    Service& operator=(Service&&) noexcept;
    Service(const Service&) = delete;
    Service& operator=(const Service&) = delete;

    void greet() const;
private:
    struct Impl;                          // forward declaration — تعریف پایین‌تر
    std::unique_ptr<Impl> impl_;
};

struct Service::Impl {                    // در فایل واقعی: داخل service.cpp
    std::string whom = "جهان";
    void greet() const { std::cout << "درود، " << whom << "!\n"; }
};
Service::Service() : impl_(std::make_unique<Impl>()) {}
Service::~Service() = default;
Service::Service(Service&&) noexcept = default;
Service& Service::operator=(Service&&) noexcept = default;
void Service::greet() const { impl_->greet(); }

// ================= ۲. CRTP: polymorphism استاتیک بدون vtable =================
template <typename Derived>
class Comparable {
public:
    // dispatch در زمان کامپایل — بدون vptr و indirect call
    bool operator<(const Derived& rhs) const {
        return static_cast<const Derived*>(this)->key() < rhs.key();
    }
    bool operator>(const Derived& rhs) const { return rhs < *static_cast<const Derived*>(this); }
};

class Item : public Comparable<Item> {
public:
    explicit Item(int k) : key_(k) {}
    int key() const { return key_; }
private:
    int key_;
};

// ================= ۳. Type erasure ساده (روحِ std::function) =================
class AnyDrawable {
public:
    template <typename T>
    AnyDrawable(T obj)                                    // هر چیزی با draw() دارد
        : self_(std::make_unique<Model<T>>(std::move(obj))) {}

    AnyDrawable(const AnyDrawable& o) : self_(o.self_ ? o.self_->clone() : nullptr) {}
    AnyDrawable& operator=(const AnyDrawable& o) {
        if (this != &o) self_ = o.self_ ? o.self_->clone() : nullptr;
        return *this;
    }
    AnyDrawable(AnyDrawable&&) noexcept = default;
    AnyDrawable& operator=(AnyDrawable&&) noexcept = default;

    void draw() const { self_->draw(); }
private:
    struct Concept {                                     // «interface» داخلی
        virtual ~Concept() = default;
        virtual void draw() const = 0;
        virtual std::unique_ptr<Concept> clone() const = 0;
    };
    template <typename T>
    struct Model final : Concept {                       // wrapper داخلی
        explicit Model(T t) : obj_(std::move(t)) {}
        void draw() const override { obj_.draw(); }
        std::unique_ptr<Concept> clone() const override {
            return std::make_unique<Model<T>>(obj_);
        }
        T obj_;
    };
    std::unique_ptr<Concept> self_;
};

struct Smile { void draw() const { std::cout << ":)\n"; } };
struct Frown { void draw() const { std::cout << ":(\n"; } };

int main() {
    // PIMPL
    Service s;
    s.greet();

    // CRTP — مقایسه بدون هیچ virtual call
    Item a(1), b(2);
    std::cout << "a<b: " << std::boolalpha << (a < b) << " a>b: " << (a > b) << '\n';

    // Type erasure — اشیاء بدون ارث مشترک، API یکسان
    std::vector<AnyDrawable> shapes;
    shapes.emplace_back(Smile{});
    shapes.emplace_back(Frown{});
    for (const auto& d : shapes) d.draw();

    AnyDrawable copy = shapes[0];    // deep-copy از طریق clone
    copy.draw();
    return 0;
}
