// ch05_classes.cpp — فصل ۵: کلاس، initializer list، static، friend، operator overload
// Compile: g++ -Wall -Wextra -std=c++20 ch05_classes.cpp -o ch05

#include <iostream>
#include <string>
#include <vector>

class Book {
public:
    // in-class member initializer: پیش‌فرض برای همهٔ constructorها
    std::string title_{};
    int pages_ = 0;

    // delegating constructor: ctor دیگر را صدا می‌زند
    explicit Book(std::string t) : Book(std::move(t), 0) {}
    Book(std::string t, int p) : title_(std::move(t)), pages_(p) {}

    // rule of zero: هیچ dtor/copy/move نوشته نشد — کامپایلر همه را درست می‌سازد
};

class Library {
public:
    void add(const Book& b) { books_.push_back(b); }
    void add(Book&& b) { books_.push_back(std::move(b)); }   // overload برای move

    std::size_t totalPages() const {
        std::size_t t = 0;
        for (const auto& b : books_) t += static_cast<std::size_t>(b.pages_);
        return t;
    }

    static int libraryCount() { return count_; }   // static member function — this ندارد

    // friend: operator<< به اعضای private دسترسی دارد
    friend std::ostream& operator<<(std::ostream& os, const Library& lib);

private:
    std::vector<Book> books_;
    inline static int count_ = 0;                 // C++17: تعریف static درون کلاس
};

std::ostream& operator<<(std::ostream& os, const Library& lib) {
    for (const auto& b : lib.books_) os << " - " << b.title_ << " (" << b.pages_ << " صفحه)\n";
    return os;
}

int main() {
    Library lib;
    lib.add(Book{"C++ Primer", 900});
    lib.add(Book{"Effective Modern C++", 300});

    std::cout << lib;
    std::cout << "مجموع صفحات: " << lib.totalPages() << '\n';

    // static را بدون هیچ شیئی صدا می‌زنیم
    std::cout << "تعداد کتابخانه‌ها: " << Library::libraryCount() << '\n';

    // operator== برای کتاب‌ها با lambda (فقط برای نمایش free operator)
    auto sameTitle = [](const Book& a, const Book& b) { return a.title_ == b.title_; };
    Book b1{"x"}, b2{"x"};
    std::cout << "sameTitle: " << std::boolalpha << sameTitle(b1, b2) << '\n';
    return 0;
}
