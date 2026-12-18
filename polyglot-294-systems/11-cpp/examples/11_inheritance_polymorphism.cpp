// درس ۱۱: وراثت، virtual و Polymorphism
// =======================================
// وراثت با : public Base انجام می‌شود. متدهای virtual در کلاس پایه و override
// در کلاس مشتق = چندریختی (polymorphism): فراخوانی متد از طریق اشاره‌گر/مرجع
// کلاس پایه، نسخه کلاس واقعی اجرا می‌شود (vtable dispatch).
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_11 examples/11_inheritance_polymorphism.cpp && /tmp/ex_11

#include <iostream>
#include <memory>
#include <string>
#include <vector>

class User {
protected:            // مثل private ولی برای فرزندان قابل دسترسی
    std::string name;
public:
    explicit User(const std::string& n) : name(n) {
        std::cout << "سازنده User: " << name << "\n";
    }
    virtual ~User() { std::cout << "مخرب User: " << name << "\n"; }  // مخرب virtual الزامی!
    virtual std::string role() const { return "کاربر عادی"; }
    virtual std::string permissions() const { return "مشاهده"; }
    std::string describe() const { return name + " (" + role() + ")"; }
};

class Writer : public User {
public:
    explicit Writer(const std::string& n) : User(n) {
        std::cout << "سازنده Writer\n";
    }
    ~Writer() override { std::cout << "مخرب Writer\n"; }
    std::string role() const override { return "نویسنده"; }
    std::string permissions() const override { return "مشاهده + نوشتن مقاله"; }
};

class Admin : public User {
public:
    explicit Admin(const std::string& n) : User(n) {
        std::cout << "سازنده Admin\n";
    }
    ~Admin() override { std::cout << "مخرب Admin\n"; }
    std::string role() const override { return "مدیر"; }
    std::string permissions() const override { return "همه کارها (full)"; }
};

int main() {
    std::cout << "=== چندریختی از طریق vector پایه ===\n";
    std::vector<std::unique_ptr<User>> users;
    users.push_back(std::make_unique<Writer>("سارا"));
    users.push_back(std::make_unique<Admin>("رضا"));
    users.push_back(std::make_unique<User>("مهمان"));

    for (const auto& u : users) {
        // فراخوانی از طریق unique_ptr<User> — اما متد کلاس واقعی اجرا می‌شود:
        std::cout << "→ " << u->describe()
                  << " | دسترسی: " << u->permissions() << "\n";
    }

    std::cout << "\n=== بدون virtual چه می‌شد؟ ===\n";
    User* u = new Writer("مریم");
    std::cout << "با virtual:  " << u->role() << "\n";   // → نویسنده
    // اگر role() virtual نبود، خروجی «کاربر عادی» می‌شد (static dispatch)
    delete u;

    std::cout << "\n=== پایان — مخرب‌ها از مشتق به پایه اجرا می‌شوند ===\n";
    return 0;
}
