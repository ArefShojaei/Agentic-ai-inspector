// ch06_smart.cpp — فصل ۶: unique_ptr / shared_ptr / weak_ptr
// Compile: g++ -Wall -Wextra -std=c++20 ch06_smart.cpp -o ch06b

#include <iostream>
#include <memory>
#include <string>
#include <vector>

struct Node {
    std::string name;
    explicit Node(std::string n) : name(std::move(n)) {
        std::cout << "[ctor] " << name << '\n';
    }
    ~Node() { std::cout << "[dtor] " << name << '\n'; }
};

int main() {
    // --- ۱. unique_ptr: مالکیت انحصاری، پیش‌فرضِ همه‌جا ---
    {
        std::unique_ptr<Node> a = std::make_unique<Node>("یکتا");
        // auto a2 = a;            // ERROR: unique_ptr قابل کپی نیست
        auto a2 = std::move(a);    // انتقال مالکیت؛ a از این پس nullptr
        std::cout << "a بعد از move: " << (a ? "non-null" : "null") << '\n';
    }   // a2 اینجا خودکار delete می‌شود

    // --- ۲. unique_ptr در container: ownerهای متعدد در vector ---
    {
        std::vector<std::unique_ptr<Node>> team;
        team.push_back(std::make_unique<Node>("رها"));
        // برای ساخت درجا: make_unique را داخل emplace_back بگذارید
        team.emplace_back(std::make_unique<Node>("نیما"));
        for (const auto& p : team) std::cout << "عضو: " << p->name << '\n';
    }   // vector dtor → dtor همهٔ Nodeها

    // --- ۳. shared_ptr: مالکیت اشتراکی با reference counting ---
    {
        auto s1 = std::make_shared<Node>("مشترک");   // refcount = 1
        {
            auto s2 = s1;                            // refcount = 2
            std::cout << "use_count = " << s1.use_count() << '\n';
        }                                            // refcount = 1
        std::cout << "use_count بعد از scope = " << s1.use_count() << '\n';
    }                                                // refcount = 0 → dtor

    // --- ۴. weak_ptr: مشاهدهٔ non-owning + شکستن حلقه ---
    std::weak_ptr<Node> observer;
    {
        auto shared = std::make_shared<Node>("هدف");
        observer = shared;
        if (auto locked = observer.lock())           // اگر زنده است، shared موقت بگیر
            std::cout << "زنده است: " << locked->name << '\n';
    }
    std::cout << "بعد از پایان scope: expired? "
              << std::boolalpha << observer.expired() << '\n';
    if (auto locked = observer.lock())               // اینجا دیگر مرده است
        std::cout << "هنوز زنده!\n";
    else
        std::cout << "weak_ptr درست تشخیص داد که شیء از بین رفته.\n";

    // --- ۵. الگوی parent/child: shared به پایین، weak به بالا (شکستن حلقه) ---
    struct Child;   // forward declaration
    struct Parent {
        std::vector<std::shared_ptr<Child>> children;   // مالکیت
        std::string name = "والد";
        ~Parent() { std::cout << "[dtor] " << name << '\n'; }
    };
    struct Child {
        std::weak_ptr<Parent> parent;                   // مشاهدهٔ غیرمالک
        std::string name = "فرزند";
        ~Child() { std::cout << "[dtor] " << name << '\n'; }
    };

    {
        auto parent = std::make_shared<Parent>();
        auto child  = std::make_shared<Child>();
        parent->children.push_back(child);
        child->parent = parent;      // اگر اینجا shared بود، حلقه → leak برای همیشه!
    }   // بدون حلقه → والد و فرزند درست آزاد شدند
    std::cout << "parent/child بدون leak آزاد شدند.\n";

    return 0;
}
