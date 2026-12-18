// درس ۱۳: Operator Overloading — سفارشی‌سازی عملگرها
// =====================================================
// در C++ می‌توانیم برای کلاس‌های خودمان معنای + - == << [] () و... تعریف کنیم.
// کلاس Money را با عملگرهای حسابی و مقایسه و جریان خروجی می‌سازیم.
//
// کامپایل: g++ -std=c++17 -Wall -Wextra -o /tmp/ex_13 examples/13_operator_overloading.cpp && /tmp/ex_13

#include <iostream>
#include <string>

class Money {
private:
    long long cents;          // پول را همیشه با integer (سنت/ریال) نگه دارید، نه double!
public:
    explicit Money(long long c = 0) : cents(c) {}

    // عملگرهای حسابی
    Money operator+(const Money& rhs) const { return Money(cents + rhs.cents); }
    Money operator-(const Money& rhs) const { return Money(cents - rhs.cents); }
    Money operator*(int factor)       const { return Money(cents * factor); }

    // عملگرهای مقایسه
    bool operator==(const Money& rhs) const { return cents == rhs.cents; }
    bool operator!=(const Money& rhs) const { return !(*this == rhs); }
    bool operator< (const Money& rhs) const { return cents <  rhs.cents; }
    bool operator> (const Money& rhs) const { return rhs < *this; }

    // عملگر انتساب ترکیبی (+=)
    Money& operator+=(const Money& rhs) { cents += rhs.cents; return *this; }

    // operator<< به‌صورت free function — چاپ مستقیم با cout
    friend std::ostream& operator<<(std::ostream& os, const Money& m) {
        os << m.cents / 100 << "." << (m.cents % 100 < 10 ? "0" : "")
           << m.cents % 100 << " تومان";
        return os;
    }

    // operator() — «functor»: شی‌ای که مثل تابع صدا زده می‌شود
    double toDollar(double rate) const { return cents / 100.0 / rate; }
};

// functor کلاسیک: یک «شیء تابع‌مانند» با state
class Clamp {
    long long lo, hi;
public:
    Clamp(long long lo_, long long hi_) : lo(lo_), hi(hi_) {}
    long long operator()(long long v) const {
        return v < lo ? lo : (v > hi ? hi : v);
    }
};

int main() {
    Money price(12550);       // ۱۲۵٫۵۰ تومان (به سنت)
    Money shipping(2000);     // ۲۰٫۰۰ تومان

    Money total = price + shipping;
    std::cout << "قیمت + ارسال = " << total << "\n";
    std::cout << "۳ برابر قیمت = " << price * 3 << "\n";

    total += Money(500);     // ۵ تومان مالیات
    std::cout << "با مالیات: " << total << "\n";

    std::cout << std::boolalpha;
    std::cout << "price == shipping؟ " << (price == shipping) << "\n";
    std::cout << "price >  shipping؟ " << (price > shipping) << "\n";

    // کلاس‌های استاندارد هم همین‌طور کار می‌کنند: string +، vector ==، ...
    std::cout << "دلار: " << price.toDollar(60000.0) << "\n";

    // functor در عمل
    Clamp clampPrice(0, 50000);
    std::cout << "clamp(99999) = " << clampPrice(99999) << "\n";
    std::cout << "clamp(-5)    = " << clampPrice(-5) << "\n";

    return 0;
}
